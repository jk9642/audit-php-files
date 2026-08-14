<?php

	$dovar="plumbee";
	if ($dovar != "plumbee") dovarError();
	$_POSTDATA=$_POST;
	fw_output("<script type='text/javascript'>openPopup(300,100,1100,600)</script>\n", "script");
	fw_output(popupBand("Levy Declaration", "")); 
	    
    $sql = "selrec licensenumber, industry, monthyear, recordstatus, wageringsystem, tradingname, businessname, custrefno, uploadtype
    		FROM _pb_remittancehead
            WHERE recordtype='Remittances Upload' AND id='".$_REQDATA['hid']."'";
    $data = getValueForPS($sql);
	if($data['industry'] == 'BM'){
		formpageBookmaker($_REQDATA, $_POSTDATA, $data);
	}else {
    	$str .= "<div style='padding:10px; margin:20px 20px; border:1px solid #b28f59; background:#fff; color:#333; font-size:14px; border-radius:5px;'>
            This is " . htmlspecialchars($industry) . "
          </div>";
    	fw_output($str);
	}
	
	function formpageBookmaker($_REQDATA, $_POSTDATA, $data = array()) {
    $companyrefnumber= $data['custrefno'] ?? '';
    $licensee        = $data['licensenumber'] ?? ''; 
    $industry        = $data['industry'] ?? '';
    $wageringsystem  = $data['wageringsystem'] ?? '';
    $tradingname     = $data['tradingname'] ?? '';
    $monthyear       = $data['monthyear'] ?? '';
    $recordstatus    = $data['recordstatus'] ?? '';
    $company = $data['businessname'];
    $custrefno = $data['custrefno'];
    $uploadtype = $data['uploadtype'];
    
	$disabled = "disabled";
	if ($uploadtype == 'Excel') {
	    $disabled = "disabled";
	}
	else {
	    if (
	        ($recordstatus == "Open") &&
	        (
	            $_SESSION['user_entitytype'] == "Sole Proprietor" ||
	            $_SESSION['user_entitytype'] == "Company Manager" ||
	            $_SESSION['user_entitytype'] == "Consultant"
	        )
	    ) {
	        $disabled = "";
	    }
	}
    // $disabled = ( in_array(strtolower($recordstatus), ["open"]) && ($_SESSION['user_entitytype'] === "Sole Proprietor" || $_SESSION['user_entitytype'] === "Company Manager" || $_SESSION['user_entitytype'] === "Consultant" ) ) ? "" : "disabled";


    // Convert YYYYMM → Month YYYY
    $month_display = preg_match("/^(\d{4})(\d{2})$/", $monthyear, $m) ? date("F Y", strtotime($m[1]."-".$m[2]."-01")) : $monthyear;

    // Fetch details
    $sqlrows = "selrec lookname, looktype, txt1
        FROM _pb_lookups
        WHERE recordtype = 'Gambling declaration details'
          AND status = 'Active'
          AND looktype = 'Bookmaker (Sport)'
        ORDER BY slno ASC";
    $res = PW_sql2rsPS($sqlrows);
    $details = [];
    while ($row = PW_fetchArray($res)) {
        $details[] = [
            'name'  => $row['lookname'],
            'count' => !empty($row['txt1']) ? (int)$row['txt1'] : 1
        ];
    }

    // Levy percentage
    $levyspercentage = "selrec txt1 from _pb_lookups where status='Active' and looktype='Gambling Industry' and lookname='Bookmaker (Sport)'";
    $levyPercentSport       = getValueForPS($levyspercentage);
    // $levyPercentSport     = floatval($levysdata['txt1']);
    
    $levyspercentage1 = "selrec txt1 from _pb_lookups where status='Active' and looktype='Gambling Industry' and lookname='Bookmaker (Horse Racing)'";
    $levyPercentHorseRacing       = getValueForPS($levyspercentage1);
    // $levyPercentHorseRacing     = floatval($levysdata1['txt1']);
    
    $levyspercentageunclaimed = "selrec txt1 from _pb_lookups where status='Active' and looktype='Gambling Industry' and lookname='Bookmaker (Unclaimed)'";
    $levyPercentunclaimed       = getValueForPS($levyspercentageunclaimed);
    

    $licensee_val       = $_POSTDATA['licensee'] ?? $licensee;
    $wageringsystem_val = str_replace("~", ", ", $_POSTDATA['wageringsystem'] ?? $wageringsystem);
    $month_val          = $_POSTDATA['month'] ?? $month_display;
    $tradingname_val    = $_POSTDATA['tradingname'] ?? $tradingname;
    
    $branchLicence_rs = PW_sql2rsPS("
	    selrec Licence_No 
	    from _pb_certificates 
	    where Consumption_Code in ('BM') 
	    and status='Active' 
	    and custrefno='".$custrefno."'
	");
	
	$licenceArr = [];
	
	foreach ($branchLicence_rs as $row) {
	    $licenceArr[] = $row['Licence_No'];
	}

	$wageringsystem_arr = [];
	$tradingname_arr = [];
	if (!empty($licenceArr)) {
	
	    $licenceStr = "'" . implode("','", $licenceArr) . "'";
	    $wageringsystem_rs = PW_sql2rsPS("
	        selrec txt1, tradingname
	        from _pb_mer_installedsystems 
	        where systemtype='Wagering System' 
	        and Category='Bookmaker' and status='Active'
	        and licencenumber IN ($licenceStr)
	    ");
	
	    foreach ($wageringsystem_rs as $row) {

	        $wageringsystem_arr[] = $row['txt1'];
	        $tradingname_arr[] = $row['tradingname'];
	    }
	}
    
    $existingId = null;
    $existingLines = [];
    $query = "selrec * FROM _pb_gambling_declarartions
              WHERE license_no = '$licensee_val'
                AND industry   = '$industry'
                AND month      = '$month_val'
                AND status     = 'Active'
                AND linkedid   = '".$_REQUEST['hid']."'";
    $existingheaderdata = PW_sql2rsPS($query);
    $data1 = getValueForPS($query);
       
    $value = !empty($data1['name']) 
        ? $data1['name'] 
        : ($_SESSION['user_entityname'] ?? '');
        
    if ($hdr = PW_fetchArray($existingheaderdata)) $existingId = $hdr['id'];

	if ($existingId) {
	    $existingLines = []; // initialize
	    $exstinglinesdata = PW_sql2rsPS("
	        selrec * FROM _pb_gambling_declarartions_lines
	        WHERE linkedto = '_pb_remittancehead'
	          AND status   = 'Active'
	          AND linkedid = '".$_REQUEST['hid']."' order by slno
	    "); 
	    while ($row = PW_fetchArray($exstinglinesdata)) {
			$system   = $row['wageringsystem'] ?? '';
			$premises = $row['licenseepremesis'] ?? '';
			$type     = $row['txt1'] ?? '';
			
			$existingLines[$system][$premises][$type] = $row;
	    }
	}

	if (isset($_POSTDATA['psubmit'])) {
	$total_payout  = 0;
	$total_win     = 0;
	$total_eol     = 0;
	$total_ops     = 0;
	$total_cems    = 0;
	$total_levy    = 0;
	
	$typesList = ['HR','SB','OTHER'];
	$keyBase   = strtolower(str_replace(' ', '', $tradingname_val));
	
	
	$rowIndexes = [];
	
	foreach ($_POSTDATA as $key => $val) {
	    if (preg_match('/_ops_(\d+)$/', $key, $m)) {
	        $rowIndexes[] = (int)$m[1];
	    }
	}
	
	$rowIndexes = array_unique($rowIndexes);
	sort($rowIndexes);
	
	foreach ($rowIndexes as $ki) {
	
	    foreach ($typesList as $type) {
	
	        $pref = $keyBase . '_' . strtolower($type);
	
	        $ops = floatval(str_replace(',', '', $_POSTDATA[$pref."_ops_$ki"] ?? 0));
	        $win = floatval(str_replace(',', '', $_POSTDATA[$pref."_win_$ki"] ?? 0));
	        $pay = floatval(str_replace(',', '', $_POSTDATA[$pref."_pay_$ki"] ?? 0));
	        $eol = floatval(str_replace(',', '', $_POSTDATA[$pref."_eol_$ki"] ?? 0));
	        $ggr = floatval(str_replace(',', '', $_POSTDATA[$pref."_ggr_$ki"] ?? 0));
	        	
			$unclaimedggr = floatval(str_replace(',', '', $_POSTDATA['new_unclaimed_0'] ?? 0));
			$unclaimedlevy = floatval(str_replace(',', '', $_POSTDATA['new_unclaimed_levy_0'] ?? 0));
	
	        // Skip empty rows
	        if ($ops == 0 && $win == 0 && $pay == 0 && $eol == 0 && $ggr == 0) {
	            continue;
	        }
	
	        $levyPercent = ($type === 'HR')
	            ? $levyPercentHorseRacing
	            : $levyPercentSport;
	
	        $levy = $ggr * ($levyPercent / 100);
	
	        $total_ops     += $ops;
	        $total_win     += $win;
	        $total_payout  += $pay;
	        $total_eol     += $eol;
	        $total_cems    += $ggr;
	        $total_levy    += $levy;
	    }
	}
	
	$total_payout += $unclaimedggr;
	$total_levy   += $unclaimedlevy;
	
	$total_levy = number_format($total_levy, 2, '.', '');


    $dsHeader = [
        'recordtype' => "Remittances Declarations",
        'license_no' => $licensee_val,
        'industry'   => $industry,
        'month'      => $month_val,
        'signature'  => $_POSTDATA['signature'] ?? '',
        'name'       => $_POSTDATA['sign_name'] ?? '',
        'capacity'   => $_POSTDATA['sign_capacity'] ?? '',
        'date'       => $_POSTDATA['sign_date'] ?? '',
        'checkbox'   => isset($_POSTDATA['declaration']) ? 1 : 0,
        'ws_in_use'              => $_POSTDATA['ws_in_use'] ?? '',
	    'ws_not_in_use'          => $_POSTDATA['ws_not_in_use'] ?? '',
	    'online_betting_url'     => $_POSTDATA['online_betting_url'] ?? '',
	    'telephone_betting'      => $_POSTDATA['telephone_betting'] ?? '',
	    'unclaimed_payouts'      => $_POSTDATA['unclaimed_payouts'] ?? '',
	    'games_approved'         => $_POSTDATA['games_approved'] ?? '',
	    'games_not_in_use'       => $_POSTDATA['games_not_in_use'] ?? '',
	    'terminals_linked'       => $_POSTDATA['terminals_linked'] ?? '',
	    'outlets_operational'    => $_POSTDATA['outlets_operational'] ?? '',
	    'outlets_not_operational'=> $_POSTDATA['outlets_not_operational'] ?? '',
	    'total_grossgambling_cash' => $total_ops,
        'total_grossgambling_cems' => $total_cems,
        'total_levypayable' => $total_levy,
        'eol' => $total_eol,
        'winningstake' => $total_win,
        'payout_total' => $total_payout,
        'unclaimedggr' => $unclaimedggr,
        'unclaimedlevy'=> $unclaimedlevy,
        'custrefno'    => $custrefno,
        'status'     => 'Active',
        'linkedid'   => $_REQUEST['hid'] ?? '',
        'linkedto'   => "_pb_remittancehead"
    ];
      
    if ($existingId) {
        $dsHeader['id'] = $existingId;
        updateRecord($dsHeader, "_pb_gambling_declarartions");
    } else {
        if (!empty($_REQUEST['hid'])) {
            $dsRemit = [];
            $dsRemit['id']                 = $_REQUEST['hid'];
            $dsRemit['levies_amount']      = $total_levy;
            $dsRemit['declaration_status'] = "Submitted";
            updateRecord($dsRemit, "_pb_remittancehead");
        }
        insertRecord($dsHeader, "_pb_gambling_declarartions");
        $lastinsertedid = $_SESSION['lastinsertedid'];
        
        $k++;
    }

    // Update remittance head totals
    if (!empty($_REQUEST['hid'])) {
        $dsRemit = [
            'id' => $_REQUEST['hid'],
            'levies_amount' => $total_levy,
            'declaration_status' => "Submitted"
        ];
        updateRecord($dsRemit, "_pb_remittancehead");
    }

	// Loop through all rows from table
	if(!$existingId){
	$total_ops = $total_win = $total_pay = $total_eol = $total_ggr = $total_levy = 0;
    $slno = 1;
    $l = 0;

    $typesList = ['HR', 'SB', 'OTHER']; // keep SAME types as UI

    foreach ($typesList as $type) {

        $suffix = strtolower($type);

        // find rows for this type
        $premisesKeys = preg_grep(
            "/{$suffix}_premises_input_\d+$/",
            array_keys($_POSTDATA)
        );

        foreach ($premisesKeys as $premisesKey) {

            preg_match('/_(\d+)$/', $premisesKey, $matches);
            $ki = $matches[1];

            list($keyPrefix) = explode("_premises_input_", $premisesKey);

            // read values
            $detailsName      = $_POSTDATA[$keyPrefix . '_name_' . $ki] ?? '';
            $ops              = floatval(str_replace(',', '', $_POSTDATA[$keyPrefix . '_ops_' . $ki] ?? 0));
            $win              = floatval(str_replace(',', '', $_POSTDATA[$keyPrefix . '_win_' . $ki] ?? 0));
            $pay              = floatval(str_replace(',', '', $_POSTDATA[$keyPrefix . '_pay_' . $ki] ?? 0));
            $eol              = floatval(str_replace(',', '', $_POSTDATA[$keyPrefix . '_eol_' . $ki] ?? 0));
            $ggr              = floatval(str_replace(',', '', $_POSTDATA[$keyPrefix . '_ggr_' . $ki] ?? 0));
            $licenseePremises = trim($_POSTDATA[$keyPrefix . '_premises_input_' . $ki] ?? '');
			$systemName = $_POSTDATA[$keyPrefix . '_system_' . $ki] ?? '';
			
		    $unclaimedggr = floatval(str_replace(',', '', $_POSTDATA['new_unclaimed_0'] ?? 0));
			$unclaimedlevy = floatval(str_replace(',', '', $_POSTDATA['new_unclaimed_levy_0'] ?? 0));

            // skip empty
            if ($ops == 0 && $win == 0 && $pay == 0 && $eol == 0 && $ggr == 0 && $licenseePremises === '') {
                continue;
            }
            
            

            // levy
            $levyPercentType = ($type === 'HR')
                ? $levyPercentHorseRacing
                : $levyPercentSport;

            $levy = round($ggr * ($levyPercentType / 100), 2);

            // totals
            $total_ops  += $ops;
            $total_win  += $win;
            $total_pay  += $pay;
            $total_eol  += $eol;
            $total_ggr  += $ggr;
            $total_levy += $levy;

            // insert line
            $dsLine = [
                'id'               => null,
                'details'          => $detailsName,
                'txt1'             => $type,
                'originalstake'    => $ops,
                'winningstake'     => $win,
                'payout'           => $pay,
                'eol'              => $eol,
                'grossgambling2'   => $ggr,
                'levypayable'      => $levy,
                'slno'             => $slno,
                'wageringsystem'   => $systemName,
                'licenseepremesis' => $licenseePremises,
                'recordtype'       => "Remittances Declarations Lines",
                'linkedid'         => $_REQUEST['hid'] ?? null,
                'linkedto'         => "_pb_remittancehead",
                'status'           => 'Active'
            ];
            // printr($dsLine);exit;
            insertRecord($dsLine, "_pb_gambling_declarartions_lines");

            $slno++;
            $l++;
        }
    }

	$total_pay  += $unclaimedggr;
    $total_levy += $unclaimedlevy;
    
    // update header once
    if ($l > 0 && !empty($_REQUEST['hid'])) {

        updateRecord([
            'id' => $_REQUEST['hid'],
            'levies_amount' => $total_levy,
            'declaration_status' => "Submitted"
        ], "_pb_remittancehead");

        $_SESSION['postbackMsg'] = "Declaration Submitted Successfully";
        fw_output("<script>parent.frames['listf'].location.reload();</script>", "script");
    }
	}
if($existingId)	{
$slno = 1;

$typesList = ['HR','SB','OTHER'];

$total_ops = $total_win = $total_pay = $total_eol = $total_ggr = $total_levy = 0;

foreach ($_POSTDATA as $key => $value) {

    if (preg_match('/line_id_(\d+)/', $key, $match)) {

        $ki = $match[1];

        $existingLineId = pw_dec($_POSTDATA['line_id_' . $ki] ?? '');

        foreach ($_POSTDATA as $k => $v) {

            if (strpos($k, "_ops_$ki") !== false) {

                $keyPrefix = str_replace("_ops_$ki", "", $k);
                break;
            }
        }

        if (empty($keyPrefix)) continue;

        $detailsName = $_POSTDATA[$keyPrefix . '_name_' . $ki] ?? '';

        $ops = floatval(str_replace(',', '', $_POSTDATA[$keyPrefix . '_ops_' . $ki] ?? 0));
        $win = floatval(str_replace(',', '', $_POSTDATA[$keyPrefix . '_win_' . $ki] ?? 0));
        $pay = floatval(str_replace(',', '', $_POSTDATA[$keyPrefix . '_pay_' . $ki] ?? 0));
        $eol = floatval(str_replace(',', '', $_POSTDATA[$keyPrefix . '_eol_' . $ki] ?? 0));
        $ggr = floatval(str_replace(',', '', $_POSTDATA[$keyPrefix . '_ggr_' . $ki] ?? 0));

        $systemVal = $_POSTDATA[$keyPrefix . '_system_' . $ki] ?? '';
        $licenseePremises = $_POSTDATA[$keyPrefix . '_premises_input_' . $ki] ?? '';

	    $unclaimedggr = floatval(str_replace(',', '', $_POSTDATA['new_unclaimed_0'] ?? 0));
		$unclaimedlevy = floatval(str_replace(',', '', $_POSTDATA['new_unclaimed_levy_0'] ?? 0));

        if (strpos($keyPrefix, '_hr') !== false) $type = 'HR';
        elseif (strpos($keyPrefix, '_sb') !== false) $type = 'SB';
        else $type = 'OTHER';

        if ($ops==0 && $win==0 && $pay==0 && $eol==0 && $ggr==0 && $licenseePremises==='') {
            continue;
        }

        $levyPercentType = ($type === 'HR')
            ? $levyPercentHorseRacing
            : $levyPercentSport;

        $levy = round($ggr * ($levyPercentType / 100), 2);

        $total_ops  += $ops;
        $total_win  += $win;
        $total_pay  += $pay;
        $total_eol  += $eol;
        $total_ggr  += $ggr;
        $total_levy += $levy;
        // printr($levy);
        

        $dsLine = [
            'id'               => $existingLineId,
            'details'          => $detailsName,
            'txt1'             => $type,
            'wageringsystem'   => $systemVal,
            'originalstake'    => $ops,
            'winningstake'     => $win,
            'payout'           => $pay,
            'eol'              => $eol,
            'grossgambling2'   => $ggr,
            'levypayable'      => $levy,
            'slno'             => $slno,
            'licenseepremesis' => $licenseePremises
        ];
        updateRecord($dsLine, "_pb_gambling_declarartions_lines");
	    
        $slno++;
    }
}
        
        $total_pay  += $unclaimedggr;
	    $total_levy += $unclaimedlevy;

	    // UPDATE HEADER TOTALS
	    updateRecord([
	        'id'                       => $existingId,
	        'total_grossgambling_cash' => $total_ops,
	        'total_grossgambling_cems' => $total_ggr,
	        'total_levypayable'        => $total_levy,
	        'winningstake'             => $total_win,
	        'payout_total'             => $total_pay,
	        'eol'                      => $total_eol,
	    ], "_pb_gambling_declarartions");
	
	    if (!empty($_REQUEST['hid'])) {
	        updateRecord([
	            'id' => $_REQUEST['hid'],
	            'levies_amount' => $total_levy,
	            'declaration_status' => "Submitted"
	        ], "_pb_remittancehead");
	    }
}
        $msg = "<div style='text-align:left;color:green;font-weight:bold;margin-left:25px'>
              Declaration ".($existingId ? "Updated" : "Submitted")." Successfully!
            </div>";
	
	}

    $existingId = null;
    $existingLines = [];
    $query = "selrec * FROM _pb_gambling_declarartions
              WHERE license_no = '$licensee_val'
                AND industry   = '$industry'
                AND month      = '$month_val'
                AND status     = 'Active'
                AND linkedid   = '".$_REQUEST['hid']."'";
    $existingheaderdata = PW_sql2rsPS($query);
    $data1 = getValueForPS($query);
       
    $value = !empty($data1['name']) 
        ? $data1['name'] 
        : ($_SESSION['user_entityname'] ?? '');
        
    if ($hdr = PW_fetchArray($existingheaderdata)) $existingId = $hdr['id'];

	if ($existingId) {
	    $existingLines = []; // initialize
	    $exstinglinesdata = PW_sql2rsPS("
	        selrec * FROM _pb_gambling_declarartions_lines
	        WHERE linkedto = '_pb_remittancehead'
	          AND status   = 'Active'
	          AND linkedid = '".$_REQUEST['hid']."' order by slno
	    "); 
	    while ($row = PW_fetchArray($exstinglinesdata)) {
			$system   = $row['wageringsystem'] ?? '';
			$premises = $row['licenseepremesis'] ?? '';
			$type     = $row['txt1'] ?? '';
			
			$existingLines[$system][$premises][$type] = $row;
	    }
	}
	// printr($existingLines);exit;

    // Checkbox handling
    $checkbox = $hdr['checkbox'] ?? 0;
    $checkedAttr = ($checkbox == 1) ? "checked" : "";

    $imgeattachdata = getValueForPS("selrec att.encfilename from _pb_attachments att inner join _pb_setup setup on setup.id = att.linkedid and setup.status='Active' where att.subject='Declarations logo' ");

    // Start HTML
    $str = "<div id='printtable' class='container'>".formTagOpen("f1 onsubmit=\"return onFormSubmit();\"")."
    <h3 align='center' style='margin-top:50px;'><b>BOOKMAKER OPERETOR MONTHLY DECLARATION</b></h3><br>".$msg;

    $str .= " <table border='0' style='border-collapse:collapse;font-size:14px;margin-left:10px; width:100%;'>
    		<tr>
        		<div id='error_message' style='color:red;font-size:14px;margin-bottom:10px;margin-left:27px'></div>
		        <td rowspan='3' style='padding:0; width:70%; vertical-align:top;'>
        	    <table border='0' style='border-collapse:separate; border-spacing:8px; width:100%;'>
                
	                <tr>
	                    <td style='padding:0; width:30%;'><b>CUSTOMER REF NUMBER:</b></td>
	                    <td style='padding:5px; border:1px solid #000; width:70%;height:10%'>$companyrefnumber</td>
	                </tr>
	
	                <tr>
	                    <td style='padding:0; width:30%;'><b>REGISTERED BUSINESS:</b></td>
	                    <td style='padding:5px; border:1px solid #000; width:70%;'>$company</td>
	                </tr>
	
	                <tr>
	                    <td style='padding:0; width:30%;'><b>MONTH:</b></td>
	                    <td style='padding:5px; border:1px solid #000; width:70%;'>$month_val</td>
	                </tr>

            	</table>
        		</td>
        		<td style='width:30%; text-align:left; vertical-align:top;'>
            		<img style='margin-left:48%; max-width:80%; height:150px;' src='".APPFULLPATH."do.php?".pw_enc("pw=Fw_imageview.php&rq1=".$imgeattachdata)."'>
        		</td>
			</tr>
			</table><br>";

    // Table headers
	$str .= "
	<div id=\"errorDiv\" style=\"color:red;font-weight:bold;margin-top:10px;\"></div>
	<table id='declarationTable' border=1 style='border-collapse:collapse;border-color:#000;width:900px;margin:0 auto;font-size:14px;text-align:center;border:2px solid black;'>
	    <tr style='background:#002060;color:#fff;'>
	        <th style='padding:5px;text-align:center;width:110px;'>Branch</th>
	        <th style='padding:5px;text-align:center;width:150px;'>Wegening System</th>
	        <th style='padding:5px;text-align:center'></th>
	        <th style='padding:5px;text-align:center'>Original Stake</th>
	        <th style='padding:5px;text-align:center'>Winning Stake</th>
	        <th style='padding:5px;text-align:center'>Pay-out</th>
	        <th style='padding:5px;text-align:center'>EOL</th>
	        <th style='padding:5px;text-align:center'>GGR</th>
	        <th style='padding:5px;text-align:center'>Levies</th>
	    </tr>";
	if(!$existingId){
$ki = 0;

$totalGroups = 1; 
$rowsPerPremisesGroup = $totalGroups * 3;

		$branchcount = getValueForPS("selrec count(Trading_Name) from _pb_certificates where Consumption_Code in ('BM') and status='Active' and custrefno='".$custrefno."'");
		$branchdropdown = PW_sql2rsPS("selrec trading_Name from _pb_certificates where Consumption_Code in ('BM') and status='Active' and custrefno='".$custrefno."'");
		$branchRows = [];
		
$wagering_map = [];

foreach ($wageringsystem_rs as $row) {

    $ws = $row['txt1'];
    $tn = $row['tradingname'];

    // handle multiple systems per trading name
    $wagering_map[$tn][] = $ws;
}

while ($row = mysqli_fetch_assoc($branchdropdown)) {
    $branchRows[] = $row;
}

$systemRowCount = [];

foreach ($branchRows as $branch) {

    $branchName = $branch['trading_Name'];

    if (empty($wagering_map[$branchName])) continue;

    $systems = array_unique($wagering_map[$branchName]);

    foreach ($systems as $system) {

        // 3 rows per branch (HR, SB, OTHER)
        $systemRowCount[$system] = ($systemRowCount[$system] ?? 0) + 3;
    }
}

$printedSystems = [];

for ($repeat = 0; $repeat < $branchcount; $repeat++) {

$branchName = $branchRows[$repeat]['trading_Name'];

    $firstPremisesPrinted = false;
    $actionButtonsPrinted = false;

    $mainPremisesInputName = "premises_group_" . $repeat;

    $name = $tradingname_val ;
    $keyPrefix = strtolower(str_replace(' ', '', $name));
    $groupId = "group_" . $keyPrefix;


	$levyPercentMap = [
	    'HR'    => $levyPercentHorseRacing,
	    'SB'    => $levyPercentSport,
	    'OTHER' => $levyPercentSport
	];

	$branchName = $branchRows[$repeat]['trading_Name'];
	
	// get wagering systems for this branch
	$systems = $wagering_map[$branchName] ?? [];


	$systems = [];
	
	if (!empty($wagering_map[$branchName])) {
	    $systems = array_unique($wagering_map[$branchName]);
	}
	if (empty($systems)) {
	    continue;
	}
    $branchRowspan = count($systems) * 3;
    
    $firstPremisesPrinted = false;
foreach ($systems as $systemName) {

    $systemPrinted = false;
    // $firstPremisesPrinted = false;

    foreach (['HR', 'SB', 'OTHER'] as $typeIndex => $type) {

        $suffix = strtolower($type);
        $prefixType = "{$keyPrefix}_{$suffix}";
        $existingOps = $existingLines[$name][$type]['originalstake'] ?? '';
        $existingWin = $existingLines[$name][$type]['winningstake'] ?? '';
        $existingPay = $existingLines[$name][$type]['payout'] ?? '';
        $existingEol = $existingLines[$name][$type]['eol'] ?? '';
        $existingGgr = number_format($existingLines[$name][$type]['grossgambling2'] ?? 0, 2);
        $existingLevy = $existingLines[$name][$type]['levypayable'] ?? 0;
        $existingid = $existingLines[$name][$type]['id'] ?? '';

        $Licenseepremesis = $existingLines[$name][$type]['licenseepremesis'] ?? '';

        $levyPercentType = isset($levyPercentMap[$type]) ? ($levyPercentMap[$type] / 100) : 0;

        $ki++;

        // if ($Licenseepremesis) {
        //     $Licenseepremesisdisplayname = $Licenseepremesis;
        // } else {
        //     $Licenseepremesisdisplayname = $tradingname_val;
        // }

        $str .= "<tr id='groupdata_{$ki}' data-group='{$groupId}' style='border:2px solid black;'>";

            if (!$firstPremisesPrinted) {
                $str .= "<td rowspan='{$branchRowspan}'>{$branchName}</td>";
                $firstPremisesPrinted = true;
            }

            if (!$systemPrinted) {
                $str .= "<td rowspan='3'>{$systemName}</td>";
                $systemPrinted = true;
            }
            
		$str .= "<input type='hidden' 
            name='{$prefixType}_system_{$ki}' 
            value='" . htmlspecialchars($systemName) . "' />";

        // if (!$firstPremisesPrinted) {	
        //     $str .= "<td rowspan='{$rowsPerPremisesGroup}' style='padding:5px;text-align:left;'>";
        //     $str .= fw_input(
        //         $mainPremisesInputName,
        //         "type='text' class='txt firstPremises' 
        //         style='width:150px; min-width:150px; max-width:150px;border-color:gray;' 
        //         oninput=\"document.querySelectorAll('.autoFill-{$repeat}').forEach(el => el.value=this.value);\"", 
        //         $Licenseepremesisdisplayname
        //     );
        //     $str .= "</td>";
        //     $firstPremisesPrinted = true;
        // }

        $str .= "<input type='hidden' 
                        name='{$prefixType}_premises_input_{$ki}' 
                        class='txt autoFill-{$repeat}' 
                        value='" . htmlspecialchars($branchName) . "' />";

        $str .= "
            <input type='hidden' name='line_id_{$ki}' value='" . pw_enc($existingid) . "' />
            <input type='hidden' name='{$keyPrefix}_name_{$ki}' value='" . htmlspecialchars($name) . "' />
        ";

        $str .= "<td style='text-align:center;width:60px; min-width:60px; max-width:60px;'>$type</td>";

        $str .= "<td>" . fw_input(
            $prefixType . '_ops_' . $ki, 
            "type='text' class='txt sum-ops' id='{$prefixType}_ops_{$ki}' 
            style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right'
            oninput=\"this.value=this.value.replace(/[^0-9.]/g,''); 
                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
                recalcTotals();calcGGR('{$prefixType}', {$ki});\"
            onblur=\"validateNotEmpty(this, 'Original Stake');
                if(this.value){
                    let num=parseFloat(this.value.replace(/,/g,'')); 
                    if(!isNaN(num)){
                        this.value=num%1===0?num.toLocaleString('en-US'):
                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
                    }
                }\" $disabled", 
            $existingOps
        ) . "</td>";

        $str .= "<td>" . fw_input(
            $prefixType . '_win_' . $ki,
            "type='text' class='txt sum-win' id='{$prefixType}_win_{$ki}'
            style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right'
            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
                recalcTotals();calcGGR('{$prefixType}', {$ki});\"
            onblur=\"validateNotEmpty(this, 'Winning Stake');
                if(this.value){
                    let num=parseFloat(this.value.replace(/,/g,'')); 
                    if(!isNaN(num)){
                        this.value=num%1===0?num.toLocaleString('en-US'):
                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
                    }
                }\" $disabled", 
            $existingWin
        ) . "</td>";

        $str .= "<td>" . fw_input(
            $prefixType . '_pay_' . $ki,
            "type='text' class='txt sum-pay' id='{$prefixType}_pay_{$ki}'
            style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right'
            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
                recalcTotals();calcGGR('{$prefixType}', {$ki});\"
            onblur=\"validateNotEmpty(this, 'Pay-out');
                if(this.value){
                    let num=parseFloat(this.value.replace(/,/g,'')); 
                    if(!isNaN(num)){
                        this.value=num%1===0?num.toLocaleString('en-US'):
                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
                    }
                }\" $disabled", 
            $existingPay
        ) . "</td>";

        $str .= "<td>" . fw_input(
            $prefixType . '_eol_' . $ki,
            "type='text' class='txt sum-eol' id='{$prefixType}_eol_{$ki}'
            style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right'
            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
                recalcTotals();\"
            onblur=\"validateNotEmpty(this, 'EOL');
                if(this.value){
                    let num=parseFloat(this.value.replace(/,/g,'')); 
                    if(!isNaN(num)){
                        this.value=num%1===0?num.toLocaleString('en-US'):
                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
                    }
                }\" $disabled", 
            $existingEol
        ) . "</td>";

        $str .= "<td>" . fw_input(
            $prefixType . '_ggr_' . $ki,
            "type='text' class='txt sum-cems' id='{$prefixType}_ggr_{$ki}' data-type='{$type}'
    						tabindex='-1'
                          style=\"width:100px; min-width:100px; max-width:100px;
				            border:transparent;
				            text-align:right;
				            pointer-events:none;
				            user-select:none;
				            background:transparent;\"
            oninput=\"this.value=this.value.replace(/[^0-9.-]/g,'');
                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
                if((this.value.match(/-/g)||[]).length>1 || 
                    (this.value.includes('-') && this.value.indexOf('-')>0))
                    this.value=this.value.replace(/-/g,'');
                let val=parseFloat(this.value.replace(/,/g,''))||0;
                let levyPercent=" . $levyPercentType . ";
                let levy=val * levyPercent;
                let el=document.getElementById('{$prefixType}_levy_{$ki}');
                if(el){
                    el.innerText = levy.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
                }
                recalcTotals();\"
            onblur=\"validateNotEmpty(this, 'GGR');
                if(this.value){
                    this.value=parseFloat(this.value.replace(/,/g,''))
                    .toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
                }\" $disabled",
            $existingGgr
        ) . "</td>";


        $str .= "<td id='{$prefixType}_levy_{$ki}' style='padding:3px;text-align:right;font-size:12px'>
                    " . number_format($existingLevy, 2) . "
                </td>";

        $str .= "</tr>";
    }
    }
}

    
    	   $str .="<tr style='color:#000;'>
			    <td style='padding:6px;text-align:left;font-size:13px'>Unclaimed</td>
			    <td colspan='4'></td>
			    <td style='border-top:1px solid black;text-align:right'>";
			    
			// if ($disabled != 'disabled')  {
			    $str .= "
		        <input type='text'
				    name='new_unclaimed_0'
				    id='new_unclaimed_0'
				    class='txt sum-pay'
				    style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right'
				    oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
				             calculateUnclaimedLevy(this);
				             recalcTotals();\"
				    onblur=\"if(this.value){
				        this.value=parseFloat(this.value.replace(/,/g,''))
				        .toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
				    }\"
				$disabled/>";
			
				
			$str .= "
			    </td>
			    <td colspan='2'></td>
			    <td style='text-align:right'>
	       			<input type='text'
					    name='new_unclaimed_levy_0'
					    id='new_unclaimed_levy_0'
					    class='txt'
					    value='0.00'
					    style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right'
					    readonly
					$disabled/>
			    </td>
			</tr>";
			// }

	}else{
$ki = 0;
$typesList = ['HR','SB','OTHER'];
$totalorginalstake	=	0;

$printedPremises = [];
foreach ($existingLines as $systemName => $premisesData) {

foreach ($premisesData as $premises => $premiseData) {

        $premisesPrinted = false;
    	$systemPrinted = false;

        foreach ($typesList as $type) {

            $ki++;

            $premisesSlug = strtolower(preg_replace('/[^a-z0-9]/i', '', $premises));

            $keyPrefix = strtolower(
                str_replace(' ', '', $systemName . '_' . $premises . '_' . $type)
            );

            $groupId = "group_" . $keyPrefix;

            $details = $premiseData[$type] ?? [];
        $ki++;
        $keyPrefix = strtolower(
		    str_replace(' ', '', $systemName . '_' . $premises . '_' . $type)
		);
        $groupId   = "group_" . $keyPrefix;
        // ⬇ SAME DATA ACCESS
        $details = $premiseData[$type] ?? [];

        $existingOps  = $details['originalstake'] ?? 0;
        $existingWin  = $details['winningstake'] ?? '';
        $existingPay  = $details['payout'] ?? '';
        $existingEol  = $details['eol'] ?? '';
        $existingGgr = str_replace(',', '', number_format($details['grossgambling2'] ?? 0, 2));
        $existingLevy = $details['levypayable'] ?? 0;
        $existingid   = $details['id'] ?? '';
        
        $totalorginalstake =	$totalorginalstake+$existingOps; 
        
        $totalwinstake +=$existingWin; 
        $totalpayout +=$existingPay;
        $totalpayout +=$data1['unclaimedggr'];
        $totaleol +=$existingEol; 
        $totalggr +=$existingGgr; 
        $totallevy +=$existingLevy; 
        $totallevy +=$data1['unclaimedlevy']; 

	if ($type === 'HR') {
	    $levyPercentType = $levyPercentHorseRacing;
	} else {
	    // SB + OTHER
	    $levyPercentType = $levyPercentSport;
	}

    $str .= "<tr id='groupdata_{$ki}' data-group='{$groupId}'>";

	if (!$printedPremises[$premises]) {
	
	$systemsCount = 0;
	foreach ($existingLines as $sName => $pData) {
	    if (isset($pData[$premises])) {
	        $systemsCount++;
	    }
	}
	
	$premisesRowspan = $systemsCount * 3;
	
	$str .= "<td rowspan='{$premisesRowspan}'>{$premises}</td>";
	
	    $printedPremises[$premises] = true;
	}
	
	if (!$systemPrinted) {
	
	    $rowspan = 3;
	
	    $str .= "<td rowspan='{$rowspan}'>{$systemName}</td>";
	
	    $systemPrinted = true;
	}

    $str .= "<input type='hidden'
                    name='{$keyPrefix}_premises_input_{$ki}'
                    class='txt autoFill-{$premisesSlug}'
                    value='" . htmlspecialchars($premises) . "' />";
                    
    $str .= "<input type='hidden' 
			    name='{$keyPrefix}_system_{$ki}' 
			    value='" . htmlspecialchars($systemName) . "' />";

    $str .= "
        <input type='hidden' name='line_id_{$ki}' value='" . pw_enc($existingid) . "' />
        <input type='hidden' name='{$systemSlug}_name_{$ki}' value='" . htmlspecialchars($systemName) . "' />
    ";

    $str .= "<td style='text-align:center;width:60px; min-width:60px; max-width:60px;'>$type</td>";

	$str .= "<td>" . fw_input(
	    $keyPrefix . '_ops_' . $ki,
	    "type='text' class='txt sum-ops' id='{$keyPrefix}_ops_{$ki}'
	     style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right'
	     oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');recalcTotals(); calcGGR('{$keyPrefix}', {$ki});\" $disabled",
	     
	    number_format($existingOps, 2)
	) . "</td>";

	$str .= "<td>" . fw_input(
	    $keyPrefix . '_win_' . $ki,
	    "type='text' class='txt sum-win' id='{$keyPrefix}_win_{$ki}'
	     style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right'
	     oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');recalcTotals(); calcGGR('{$keyPrefix}', {$ki});\" $disabled",
	    number_format($existingWin, 2)
	) . "</td>";

	$str .= "<td>" . fw_input(
	    $keyPrefix . '_pay_' . $ki,
	    "type='text' class='txt sum-pay' id='{$keyPrefix}_pay_{$ki}'
	     style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right'
	     oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');recalcTotals(); calcGGR('{$keyPrefix}', {$ki});\" $disabled",
	    number_format($existingPay, 2)
	) . "</td>";


    $str .= "<td>" . fw_input($keyPrefix . '_eol_' . $ki,
        "type='text' class='txt sum-eol' id='{$keyPrefix}_eol_{$ki}'
         style=\"width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right\"
         oninput='this.value=this.value.replace(/[^0-9.]/g,'');recalcTotals()' $disabled",
        number_format($existingEol, 2)
    ) . "</td>";

    $str .= "<td>" . fw_input($keyPrefix . '_ggr_' . $ki,
        "type='text' class='txt sum-cems' id='{$keyPrefix}_ggr_{$ki}' data-type='{$type}'
				  tabindex='-1'
              style=\"width:100px; min-width:100px; max-width:100px;
            border:transparent;
            text-align:right;
            pointer-events:none;
            user-select:none;
            background:transparent;\"
                     oninput=\"this.value=this.value.replace(/[^0-9.-]/g,'');
                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
                if((this.value.match(/-/g)||[]).length>1 || 
                    (this.value.includes('-') && this.value.indexOf('-')>0))
                    this.value=this.value.replace(/-/g,'');
                let val=parseFloat(this.value.replace(/,/g,''))||0;
                let levyPercent=" . $levyPercentType . ";
                let levy=val * levyPercent;
                let el=document.getElementById('{$prefixType}_levy_{$ki}');
                if(el){
                    el.innerText = levy.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
                }
                recalcTotals();\" $disabled",
        number_format($existingGgr, 2)
    ) . "</td>";

    // LEVY
    $str .= "<td id='{$keyPrefix}_levy_{$ki}'
             style='padding:3px;text-align:right;font-size:12px'>" .
             number_format($existingLevy, 2) .
             "</td>";

    $str .= "</tr>";
}
}
}
$str .="<tr style='color:#000;'>
			    <td style='padding:6px;text-align:left;font-size:13px'>Unclaimed</td>
			    <td colspan='4'></td>
			    <td style='border-top:1px solid black;text-align:right'>";
			    
			// if ($disabled != 'disabled')  {
			    $str .= "
		        <input type='text'
				    name='new_unclaimed_0' id='new_unclaimed_0' class='txt sum-cems'
				    value='".number_format($data1['unclaimedggr'] ?? 0, 2)."'
				    style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right'
				    oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
				             calculateUnclaimedLevy(this);
				             recalcTotals();\"
				    onblur=\"if(this.value){
				        this.value=parseFloat(this.value.replace(/,/g,''))
				        .toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
				    }\"
				$disabled/>";
			
				
			$str .= "
			    </td>
			     <td colspan='2'></td>
			    <td style='text-align:right'>
			        <input type='text'
					    name='new_unclaimed_levy_0'
					    id='new_unclaimed_levy_0'
					    class='txt'
					    value='".number_format($data1['unclaimedlevy'] ?? 0, 2)."'
					    style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right'
					    readonly
					$disabled/>
			    </td>
			</tr>";
			// }

	}
	// 	$str .= "
	// <tr 
	// style='color:#000;'>
	//     <td style='padding:6px;text-align:left;font-size:13px'>Unclaimed</td>
	//     <td colspan='6'></td>
	// <td style='border-top:1px solid black'>";
	// if ($disabled != 'disabled')  {
	//   $str .="  ".fw_input('unclaimed', "type='text' class='txt' style='width:150px;max-width:150px;min-width:150px;border:transparent;text-align:right;")." ";
	// }
	// $str .="</td>
	//     <td style='display:none;' colspan='2'></td>
	// </tr>";
	// printr($data1);
	
	$str .= "<br><tr style='font-weight:bold;'>
	            <td style='padding:5px;text-align:left;'><b>TOTAL</b></td>
	            <td style='text-align:left;padding:3px'></td>
	            <td style='text-align:left;padding:3px'></td>
	            <td id='total_ops' style='text-align:left;padding:3px;text-align:right'>" . number_format($data1['total_grossgambling_cash'] ?? $totalorginalstake, 2) . "</td>
	            <td id='total_win' style='text-align:left;padding:3px;text-align:right'>" . number_format($data1['winningstake'] ?? $totalwinstake, 2) . "</td>
	            <td id='total_pay' style='text-align:left;padding:3px;text-align:right'>" . number_format($data1['payout_total'] ?? $totalpayout, 2) . "</td>
	            <td id='total_eol' style='text-align:left;padding:3px;text-align:right'>" . number_format($data1['eol'] ?? $totaleol, 2) . "</td>
	            <td id='total_ggr' style='text-align:left;padding:3px;text-align:right'>" . number_format($data1['total_grossgambling_cems'] ?? $totalggr, 2) . "</td>
	            <td id='total_levy' style='text-align:left;padding:3px;text-align:right'>" . number_format($data1['total_levypayable'] ?? $totallevy, 2) . "</td>
	            <td></td>
	        </tr>
	    </table>
		<br>
		<div style='font-size:13px;font-style:italic;margin-left:17px'>
		    <b>HR</b> – Horse Racing&nbsp;&nbsp;&nbsp;&nbsp;
		    <b>SB</b> – <i>Sports Betting (incl numbers)</i>&nbsp;&nbsp;&nbsp;&nbsp;
		    <b>EOL</b> – Excess of Liability
		</div><br>";

	// $str .= "<table style='border-collapse:collapse;width:100%;font-size:14px;margin-left:15px'>";
	// if($data1['ws_in_use']){
 //   	$wageringsystemdisplayname = $data1['ws_in_use'];
 //   }else{
 //   	$wageringsystemdisplayname = $wageringsystem;
 //   }
	// $str .= "<tr>
	//     <td style='width:40%;padding:4px;'>Approved System(s) (AS) in use:</td>
	//     <td colspan='2'>" . 
	//         fw_input('ws_in_use', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;'$disabled", $wageringsystemdisplayname ?? '') . 
	//     "</td>
	// </tr>";
	
	// $str .= "<tr>
	//     <td style='padding:4px;'>WS approved but not in use (state if \"not applicable\"):</td>
	//     <td colspan='2'>" . 
	//         fw_input('ws_not_in_use', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;'$disabled", $data1['ws_not_in_use'] ?? '') . 
	//     "</td>
	// </tr>";
	
	// $str .= "<tr>
	//     <td style='padding:4px;'>Online betting URL approved and linked to WS:</td>
	//     <td colspan='2'>" . 
	//         fw_input('online_betting_url', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;'$disabled", $data1['online_betting_url'] ?? '') . 
	//     "</td>
	// </tr>";
	
	// $str .= "<tr>
	//     <td style='padding:4px;'>Telephone betting in use (Y/N):</td>
	//     <td style='width:30%;'>" . 
	//         fw_input('telephone_betting', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;'$disabled", $data1['telephone_betting'] ?? '') . 
	//     "</td>
	//     <td rowspan='8' style='vertical-align:top;font-style:italic;padding:5px;'>*Details thereof to be provided with declaration</td>
	// </tr>";
	
	// $str .= "<tr>
	//     <td style='padding:4px;'>*Unclaimed payouts returned to GGR:</td>
	//     <td>" . 
	//         fw_input('unclaimed_payouts', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;'$disabled", $data1['unclaimed_payouts'] ?? '') . 
	//     "</td>
	// </tr>";
	
	// $str .= "<tr>
	//     <td style='padding:4px;'>Number of games approved by MER:</td>
	//     <td>" . 
	//         fw_input('games_approved', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;'$disabled", $data1['games_approved'] ?? '') . 
	//     "</td>
	// </tr>";
	
	// $str .= "<tr>
	//     <td style='padding:4px;'>Number of games approved by MER but not in use:</td>
	//     <td>" . 
	//         fw_input('games_not_in_use', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;'$disabled", $data1['games_not_in_use'] ?? '') . 
	//     "</td>
	// </tr>";
	
	// $str .= "<tr>
	//     <td style='padding:4px;'>Number of terminals linked to WS:</td>
	//     <td>" . 
	//         fw_input('terminals_linked', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;'$disabled", $data1['terminals_linked'] ?? '') . 
	//     "</td>
	// </tr>";
	
	// $str .= "<tr>
	//     <td style='padding:4px;'>Number of outlets (operational):</td>
	//     <td>" . 
	//         fw_input('outlets_operational', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;'$disabled", $data1['outlets_operational'] ?? '') . 
	//     "</td>
	// </tr>";
	
	// $str .= "<tr>
	//     <td style='padding:4px;'>Number of outlets (not operational):</td>
	//     <td>" . 
	//         fw_input('outlets_not_operational', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;'$disabled", $data1['outlets_not_operational'] ?? '') . 
	//     "</td>
	// </tr>";
	
	// $str .= "</table><br>";
    
	$str .= "
		
		<br>
		<div id='errorMsg' style='width:900px;margin:0 auto;font-size:14px;color:red;text-align:left;display:none;'></div>
		<div style='width:900px;margin:0 auto;font-size:14px;line-height:1.6;'>
		    <label style='display:flex;align-items:flex-start;gap:8px;cursor:pointer;'>
		        <input type='checkbox' name='declaration' value='1' style='margin-top:4px;' $checkedAttr $disabled>
		        <span>I declare that the particulars in this return are true and correct and agree to the approved systems and approvals in place by MER.</span>
		    </label>
		</div>
		
		<br>
		
		<table border=0 style='width:900px;margin:0 auto;font-size:14px;'>
		    <tr>
		        <td style='padding:5px;'>
		            <b>NAME:</b><br>
		            ".fw_input('sign_name', "type='text' class='txt' style='border:1px solid #000;' readonly $disabled", $value)."
		        </td>
		    </tr>
		    <tr>
		        <td style='padding:5px;'>
		            <b>CAPACITY:</b><br>
		            ".fw_input('sign_capacity', "type='text' class='txt' style='border:1px solid #000;' $disabled", $data1['capacity'] ?? "")."
		        </td>
		    </tr>
		    <tr>
		        <td colspan=3 style='padding:5px;'>
		            <b>DATE:</b><br>
		            ".fw_input('sign_date', "type='date' class='txt' style='border:1px solid #000;' max='" . date('Y-m-d') . "' $disabled", $data['date'] ?? date('Y-m-d'))."
		        </td>
		    </tr>
		</table>
		
		<br>
		
		<div style='text-align:center;'>";
		if ($disabled != 'disabled') {
		    $str .= fw_input(
		        'psubmit',
		        "type='submit' class='btn btn-xs btn-primary' onclick=\"return validateForm();\"",
		        ($existingId ? "Update" : "Submit")
		    ) . "&nbsp;&nbsp;";
		}
		$str .= "
		</div>
		
		".formTagClose()."
		</div>";

    // JS
    $str .= "<script>
    
		function calculateUnclaimedLevy(input) {
		
		   const levyPercentunclaimed = parseFloat(\"$levyPercentunclaimed\") || 0;
		
		    if (!input || !input.id) return;
		
		    let unclaimed = parseFloat(input.value.replace(/,/g, '')) || 0;
		
		    let levy = (unclaimed * levyPercentunclaimed) / 100;
		
		    let levyField = null;
		
		    // CASE 1: existing rows
		    if (input.id.includes('_unclaimed') && !input.id.startsWith('new_')) {
		        levyField = document.getElementById(
		            input.id.replace('_unclaimed', '_unclaimed_levy')
		        );
		    }
		
		    // CASE 2: new rows
		    if (input.id.startsWith('new_unclaimed_')) {
		        let idx = input.id.split('_').pop();
		        levyField = document.getElementById('new_unclaimed_levy_' + idx);
		    }
		
		    if (levyField) {
		        levyField.value = levy.toLocaleString('en-US', {
		            minimumFractionDigits: 2,
		            maximumFractionDigits: 2
		        });
		    }
		}
		function calcGGR(prefixType, ki) {
		
		    let ops = parseFloat(
		        (document.getElementById(prefixType + '_ops_' + ki)?.value || '0')
		        .replace(/,/g, '')
		    ) || 0;
		
		    let win = parseFloat(
		        (document.getElementById(prefixType + '_win_' + ki)?.value || '0')
		        .replace(/,/g, '')
		    ) || 0;
		
		    let pay = parseFloat(
		        (document.getElementById(prefixType + '_pay_' + ki)?.value || '0')
		        .replace(/,/g, '')
		    ) || 0;
		
		    let ggr = 0;
		
		    let ggrEl = document.getElementById(prefixType + '_ggr_' + ki);
		    if (!ggrEl) return;
		
		    // HR → Winning Stake - Payout
		    if (ggrEl.dataset.type === 'HR') {
		        ggr = pay - win;
		    }
		    // SB / OTHER → Original Stake - Payout
		    else {
		        ggr = ops - pay;
		    }
		
		    // Set value ONLY (rest handled by existing oninput)
		    ggrEl.value = ggr.toFixed(2);
		
		    // Trigger existing oninput logic of GGR field
		    ggrEl.dispatchEvent(new Event('input'));
		}


	function recalcTotals() {
	    let totalOps = 0, totalWin = 0, totalPay = 0, totalEol = 0, totalGgr = 0, totalLevy = 0;
	
	    // Parse levy percentages safely
	    const levyPercentHorseRacing = parseFloat(\"$levyPercentHorseRacing\") || 0;
	    const levyPercentSport = parseFloat(\"$levyPercentSport\") || 0;
	    const levyPercentunclaimed = parseFloat(\"$levyPercentunclaimed\") || 0;
	    
	    // Helper to clean numbers
	    const val = n => parseFloat(String(n).replace(/,/g,'').trim()) || 0;
	
	    // OPS
	    document.querySelectorAll('.sum-ops').forEach(i => totalOps += val(i.value));
	    // WIN
	    document.querySelectorAll('.sum-win').forEach(i => totalWin += val(i.value));
	    // PAY
	    document.querySelectorAll('.sum-pay').forEach(i => totalPay += val(i.value));
	    // EOL
	    document.querySelectorAll('.sum-eol').forEach(i => totalEol += val(i.value));
	
	    // GGR + LEVY
	    document.querySelectorAll('.sum-cems').forEach(input => {
	        let ggrVal = val(input.value);
	        totalGgr += ggrVal;
	
			let levyPercent = input.id.includes('_hr_')
			    ? levyPercentHorseRacing
			    : levyPercentSport; // SB + OTHER
	        let levyAmount = ggrVal * (levyPercent / 100);
	
	        // Update levy cell
	        let levyEl = document.getElementById(input.id.replace('_ggr_', '_levy_'));
	        if (levyEl) levyEl.innerText = levyAmount.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});
	
	        totalLevy += levyAmount;
	    });
	    
	    let unclaimedInput = document.getElementById('new_unclaimed_0');
	    let unclaimed = unclaimedInput ? val(unclaimedInput.value) : 0;
	
	    let unclaimedLevy = unclaimed * (levyPercentunclaimed / 100);
	
	    // Update unclaimed levy field
	    let unclaimedLevyField = document.getElementById('new_unclaimed_levy_0');
	    if (unclaimedLevyField) {
	        unclaimedLevyField.value = unclaimedLevy.toLocaleString('en-US',{
	            minimumFractionDigits:2,
	            maximumFractionDigits:2
	        });
	    }
	
	    totalLevy += unclaimedLevy;
	    
	    // Update total row
	    document.getElementById('total_ops').innerText  = totalOps.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});
	    document.getElementById('total_win').innerText  = totalWin.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});
	    document.getElementById('total_pay').innerText  = totalPay.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});
	    document.getElementById('total_eol').innerText  = totalEol.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});
	    document.getElementById('total_ggr').innerText  = totalGgr.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});
	    document.getElementById('total_levy').innerText = totalLevy.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});

	}


	function validateForm() {
		var name = document.getElementsByName('sign_name')[0].value.trim();
        var capacity = document.getElementsByName('sign_capacity')[0].value.trim();
        var date = document.getElementsByName('sign_date')[0].value.trim();
        var checkbox = document.getElementsByName('declaration')[0].checked;
        var errorDiv = document.getElementById('errorMsg');
        
        errorDiv.style.display = 'none';
        errorDiv.innerHTML = '';

        if(name === '' || capacity === '' || date === '' || !checkbox) {
            var errors = [];
            if(name === '') errors.push('Name is required');
            if(capacity === '') errors.push('Capacity is required');
            if(date === '') errors.push('Date is required');
            if(!checkbox) errors.push('Declaration must be accepted');

            errorDiv.innerHTML = errors.join('<br>');
            errorDiv.style.display = 'block';
            return false; // stop form submit
        }

        return true; // allow submit
    }
    
    	function onFormSubmit() {

	    if (!validateForm()) {
	        return false;
	    }
	
	    // show spinner ONLY after validation passes
	    showProgress('Submitting Declaration...', 0);
	
	    // allow form submit
	    return true;
	}
    
    function validateNotEmpty(input, fieldName) {
	    const errorDiv = document.getElementById('errorDiv');
	    if (input.value.trim() === '') {
	        errorDiv.textContent = fieldName + ' field cannot be empty!';
	        input.style.borderColor = 'red';
	    } else {
	        errorDiv.textContent = '';
	        input.style.borderColor = 'gray';
	    }
	}
	
document.addEventListener('DOMContentLoaded', function () {
    const firstInput = document.querySelector('.firstPremises');
    const autoFillInputs = document.querySelectorAll('[class^=\"autoFill-\"]');

    if (firstInput) {
        // Fill all on load
        autoFillInputs.forEach(input => input.value = firstInput.value);

        // Update dynamically as you type
        firstInput.addEventListener('input', function () {
            autoFillInputs.forEach(input => input.value = firstInput.value);
        });
    }
});
    </script>";

    fw_output($str,"script");
}
	
		
	
?>