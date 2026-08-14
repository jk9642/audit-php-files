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

	if ($recordstatus == "Open" && ($uploadtype === 'Excel' || trim($uploadtype) === "")) {
	    $fieldreadonly = "";
	} else {
	    $fieldreadonly = "disabled";
	}
	
	if ($uploadtype == 'Excel') {
	    $disabled = "disabled";
	    $inputStyle .= "border:transparent;";
	}
	else{
		if (($recordstatus == "Open") && ($_SESSION['user_entitytype'] == "Sole Proprietor" ||$_SESSION['user_entitytype'] == "Company Manager" ||      $_SESSION['user_entitytype'] == "Consultant") ) {
		     $disabled = "";
		     $inputStyle .= "box-shadow: inset 0 0 3px #B2BEB5;";
		}
	}
    
    if ($fieldreadonly != "disabled") {
    	$inputStyle1 .= "box-shadow: inset 0 0 3px #B2BEB5;";
	} else {
	    $inputStyle1 .= "border:transparent;";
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
	    $existingLines = [];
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
$total_winning       = 0;
$total_win           = 0;
$total_adjustments   = 0;
$total_originalstake = 0;
$total_ggr           = 0;
$total_levy          = 0;

$typesList = ['HR', 'SB', 'OTHER'];
$modesList = ['Retail', 'Online'];

foreach ($typesList as $type) {

    $suffix = strtolower($type);

    foreach ($modesList as $mode) {

        if ($type == 'HR') {
            $pattern = "/{$suffix}_{$mode}_originalstake_\\d+$/i";
        } else {
            $pattern = "/{$suffix}_{$mode}_amountwagered_\\d+$/i";
        }

        $matchedKeys = preg_grep(
            $pattern,
            array_keys($_POSTDATA)
        );

        foreach ($matchedKeys as $fieldKey) {

            preg_match('/_(\d+)$/', $fieldKey, $matches);

            $ki = $matches[1];

            preg_match(
                '/^(.*?)_' . $suffix . '_' . $mode . '_/i',
                $fieldKey,
                $prefixMatch
            );

            $keyPrefix = $prefixMatch[1] ?? '';


                $originalstake = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_originalstake_{$ki}"] ?? 0));

                $win = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_win_{$ki}"] ?? 0));

                $winning = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_winning_{$ki}"] ?? 0));

                $adjustments = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_adjustments_{$ki}"] ?? 0));

                $ggr = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_ggr_{$ki}"] ?? 0));

                $amountwagered = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_amountwagered_{$ki}"] ?? 0));

                $winningbetpaid = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_winningbetpaid_{$ki}"] ?? 0));

                $grossprofit = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_grossprofit_{$ki}"] ?? 0));

			if ($type === 'HR') {
			
			    $levyPercentType = $levyPercentHorseRacing;
			
			    $levy1 = round(
			        $winning * ($levyPercentType / 100),
			        2
			    );
			    
			    $total_levy          += $levy1;
			
			} else{
			
			    $levyPercentType = $levyPercentSport;
			
			    $levy2 = round(
			        $grossprofit * ($levyPercentType / 100),
			        2
			    );
			    
			    $total_levy += $levy2;
			}

            $total_originalstake += $originalstake;
            $total_win           += $win;
            $total_winning       += $winning;
            $total_adjustments   += $adjustments;
            $total_ggr           += $ggr;

        }
    }
}
$unclaimedggr = floatval(
    str_replace(',', '', $_POSTDATA['new_unclaimed_0'] ?? 0)
);

$unclaimedlevy = floatval(
    str_replace(',', '', $_POSTDATA['new_unclaimed_levy_0'] ?? 0)
);

$total_winning += $unclaimedggr;
$total_levy    += $unclaimedlevy;

$total_levy = number_format($total_levy, 2, '.', '');

$dsHeader = [

    'recordtype' => "Remittances Declarations",
    'license_no' => $licensee_val,
    'industry'   => $industry,
    'month'      => $month_val,
    'name'       => $_POSTDATA['sign_name'] ?? '',
    'capacity'   => $_POSTDATA['sign_capacity'] ?? '',
    'date'       => $_POSTDATA['sign_date'] ?? '',
    'checkbox'   => isset($_POSTDATA['declaration']) ? 1 : 0,
    'total_grossgambling_cash' => $total_originalstake,
    'total_grossgambling_cems' => $total_ggr,
    'total_levypayable' => $total_levy,
    'winningstake' => $total_win,
    'payout_total' => $total_winning,
    'unclaimedggr' => $unclaimedggr,
    'unclaimedlevy'=> $unclaimedlevy,
    'custrefno'    => $custrefno,
    'status'     => 'Active',
    'linkedid'   => $_REQUEST['hid'] ?? '',

    'linkedto'   => "_pb_remittancehead"
];

if ($existingId) {

    $dsHeader['id'] = $existingId;
    
    if ($existingId) {
        $dsRemit = [
            'id' => $_REQUEST['hid'],
            'levies_amount' => $total_levy,
            'declaration_status' => "Submitted"
        ];
        updateRecord($dsRemit, "_pb_remittancehead");
    }
    
    updateRecord($dsHeader,"_pb_gambling_declarartions");

} else {

    if (!empty($_REQUEST['hid'])) {

        $dsRemit = [];
        $dsRemit['id'] = $_REQUEST['hid'];
        $dsRemit['levies_amount'] = $total_levy;
        $dsRemit['declaration_status'] = "Submitted";

        updateRecord($dsRemit,"_pb_remittancehead");
    }
    insertRecord($dsHeader, "_pb_gambling_declarartions");
    $lastinsertedid = $_SESSION['lastinsertedid'];

    $k++;
}


    $total_originalstake = 0;
    $total_win           = 0;
    $total_winning       = 0;
    $total_adjustments   = 0;
    $total_ggr           = 0;
    $total_levy          = 0;

    $slno = 1;
    $l    = 0;

    $typesList = ['HR', 'SB', 'OTHER'];
    $modesList = ['Retail', 'Online'];

    foreach ($typesList as $type) {


        $suffix = strtolower($type);

        foreach ($modesList as $mode) {

            if ($type == 'HR') {
                $pattern = "/{$suffix}_{$mode}_originalstake_\\d+$/i";
            } else {
                $pattern = "/{$suffix}_{$mode}_amountwagered_\\d+$/i";
            }

            $matchedKeys = preg_grep(
                $pattern,
                array_keys($_POSTDATA)
            );
            
            foreach ($matchedKeys as $fieldKey) {

                preg_match('/_(\d+)$/', $fieldKey, $matches);

                $ki = $matches[1];

                preg_match(
                    '/^(.*?)_' . $suffix . '_' . $mode . '_/i',
                    $fieldKey,
                    $prefixMatch
                );

                $keyPrefix = $prefixMatch[1] ?? '';

                $detailsName = $_POSTDATA["{$keyPrefix}_name_{$ki}"] ?? '';

                $licenseePremises = trim(
                    $_POSTDATA["{$keyPrefix}_{$suffix}_premises_input_{$ki}"] ?? ''
                );

                $systemName = $_POSTDATA["{$keyPrefix}_{$suffix}_system_{$ki}"] ?? '';
                $prefixType = "{$keyPrefix}_{$suffix}_{$mode}";
					$row_id_key = "{$prefixType}_id_{$ki}";
					$existingIdForRow = $_POSTDATA[$row_id_key] ?? '';
                    
                    $originalstake = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_originalstake_{$ki}"] ?? 0));

                    $win = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_win_{$ki}"] ?? 0));

                    $winning = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_winning_{$ki}"] ?? 0));

                    $adjustments = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_adjustments_{$ki}"] ?? 0));

                    $ggr = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_ggr_{$ki}"] ?? 0));

                    $amountwagered = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_amountwagered_{$ki}"] ?? 0));

                    $winningbetpaid = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_winningbetpaid_{$ki}"] ?? 0));

                    $grossprofit = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_grossprofit_{$ki}"] ?? 0));


                // if (
                //     $originalstake == 0 &&
                //     $win == 0 &&
                //     $winning == 0 &&
                //     $adjustments == 0 &&
                //     $ggr == 0
                // ) {
                //     continue;
                // }

				if ($type === 'HR') {
				
				    $levyPercentType = $levyPercentHorseRacing;
				
				    $levypayable = round(
				        $winning * ($levyPercentType / 100),
				        2
				    );
				
				    $total_levy += $levypayable;
				
				} else {
				
				    $levyPercentType = $levyPercentSport;
				
				    $levypayable = round(
				        $grossprofit * ($levyPercentType / 100),
				        2
				    );
				
				    $total_levy += $levypayable;
				}

                $total_originalstake += $originalstake;
                $total_win           += $win;
                $total_winning       += $winning;
                $total_adjustments   += $adjustments;
                $total_ggr           += $ggr;

                $dsLine = [
                	
                    'details'          => $detailsName,
                    'txt1'             => $type,
                    'txt2'             => $mode,
                    'originalstake'    => $originalstake,
                    'winningstake'     => $win,
                    'winning'          => $winning,
                    'adjustments'      => $adjustments,
                    'amountwagered'    => $amountwagered,
                    'winningbetpaid'   => $winningbetpaid,
                    'grossprofit'      => $grossprofit,
                    'grossgambling2'   => $ggr,
                    'levypayable'      => $levypayable,
                    'slno'             => $slno,
                    'wageringsystem'   => $systemName,
                    'licenseepremesis' => $licenseePremises,
                    'recordtype'       => "Remittances Declarations Lines",
                    'linkedid'         => $_REQUEST['hid'] ?? null,
                    'linkedto'         => "_pb_remittancehead",
                    'status'           => 'Active'
                ];
				if ($existingId) {
				
				    $dsLine['id'] = $existingIdForRow;

				    updateRecord($dsLine, "_pb_gambling_declarartions_lines");
				
				} else {
				    insertRecord($dsLine, "_pb_gambling_declarartions_lines");
				}
                $slno++;
                $l++;
            }
        }
    }

    $unclaimedggr = floatval(
        str_replace(
            ',',
            '',
            $_POSTDATA['new_unclaimed_0'] ?? 0
        )
    );

    $unclaimedlevy = floatval(
        str_replace(
            ',',
            '',
            $_POSTDATA['new_unclaimed_levy_0'] ?? 0
        )
    );

    $total_ggr  += $unclaimedggr;
    $total_levy += $unclaimedlevy;
    if ($l > 0 && !empty($_REQUEST['hid'])) {

        updateRecord([
            'id' => $_REQUEST['hid'],
            'levies_amount' => $total_levy,
            'declaration_status' => "Submitted"
        ], "_pb_remittancehead");

        $_SESSION['postbackMsg'] =
            "Declaration Submitted Successfully";

        fw_output(
            "<script>parent.frames['listf'].location.reload();</script>",
            "script"
        );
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
			$mode     = $row['txt2'] ?? '';
			
			$existingLines[$system][$premises][$type][$mode] = $row;
	    }
	}

    $checkbox = $hdr['checkbox'] ?? 0;
    $checkedAttr = ($checkbox == 1) ? "checked" : "";

    $imgeattachdata = getValueForPS("selrec att.encfilename from _pb_attachments att inner join _pb_setup setup on setup.id = att.linkedid and setup.status='Active' where att.subject='Declarations logo' ");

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


	$str .= "
	<div id=\"errorDiv\" style=\"color:red;font-weight:bold;margin-top:10px;\"></div>
	<table id='declarationTable' border=1 style='border-collapse:collapse;border-color:#000;width:900px;margin:0 auto;font-size:14px;text-align:center;border:2px solid black;'>
	    <tr style='background:#002060;color:#fff;'>
	        <th style='padding:5px;text-align:center;width:110px;'>Branch</th>
	        <th style='padding:5px;text-align:center;width:150px;'>Wagering System</th>
	        <th colspan = '7' style='padding:5px;text-align:center'>Details</th>
	    </tr>";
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
    // $systems = ['BetNova','Nova'];
    
foreach ($systems as $systemName) {

    $systemPrinted = false;

    foreach (['HR', 'SB', 'OTHER'] as $typeIndex => $type) {

        $suffix = strtolower($type);
        $prefixType = "{$keyPrefix}_{$suffix}";

        $Licenseepremesis = $existingLines[$systemName][$name][$type]['licenseepremesis'] ?? '';

        $levyPercentType = isset($levyPercentMap[$type]) ? ($levyPercentMap[$type] / 100) : 0;

        $ki++;

			$branchRowspan =24;
            if (!$firstPremisesPrinted) {
                $str .= "<tr><td rowspan='{$branchRowspan}'>{$branchName}</td>";
                $firstPremisesPrinted = true;
            }
			
            if (!$systemPrinted) {
                $str .= "<td rowspan='24'>{$systemName}</td>";
                $systemPrinted = true;
            }
            
		$str .= "<input type='hidden' 
            name='{$prefixType}_system_{$ki}' 
            value='" . htmlspecialchars($systemName) . "' />";
		
        $str .= "<input type='hidden' 
                        name='{$prefixType}_premises_input_{$ki}' 
                        class='txt autoFill-{$repeat}' 
                        value='" . htmlspecialchars($branchName) . "' />";
		for($i = 1;$i<=2;$i++){
			if($type == 'HR'){
				if($i == 1){
					$mode = 'Retail';
					$existingid = $existingLines[$systemName][$name][$type][$mode]['id'] ?? '';
				}else{
					$mode = 'Online';
					$existingid = $existingLines[$systemName][$name][$type][$mode]['id'] ?? '';
				}

				$existingoriginalstake = $existingLines[$systemName][$name][$type][$mode]['originalstake'] ?? '';
		        $existingWin = $existingLines[$systemName][$name][$type][$mode]['winningstake'] ?? '';
		        $existingwinning = $existingLines[$systemName][$name][$type][$mode]['winning'] ?? '';
		        $existingadjustments = $existingLines[$systemName][$name][$type][$mode]['adjustments'] ?? '';
		        $existingGgr = number_format($existingLines[$systemName][$name][$type][$mode]['grossgambling2'] ?? 0, 2);
		        $existingLevy = $existingLines[$systemName][$name][$type][$mode]['levypayable'] ?? 0;
		        
				$prefixType = "{$keyPrefix}_{$suffix}_{$mode}";

		        $str .= "
		            <input type='hidden' name='{$prefixType}_id_{$ki}' value='" . $existingid . "' />
		            <input type='hidden' name='{$keyPrefix}_name_{$ki}' value='" . htmlspecialchars($name) . "' />
		        ";
		        
		        $str .= "<td colspan = '8' style='background:#002060;color:#fff;text-align:left;width:60px; min-width:60px; max-width:60px;'>$type ({$mode})</td></tr>";
		
		        $str .= "<tr>
		        <td style='text-align:left;padding:3px;width:25%;'>Original Stake</td>
		        <td colspan = '3'>" . fw_input(
		            $prefixType . '_originalstake_' . $ki .'_display',
		            "type='text' class='txt sum-originalstake' id='{$prefixType}_originalstake_{$ki}_display' 
		            style='$inputStyle width:100px; min-width:100px; max-width:100px;text-align:right'
		            oninput=\"this.value=this.value.replace(/[^0-9.]/g,''); 
		                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
		                recalcTotals();calcGGR('{$prefixType}', {$ki});document.getElementById('{$prefixType}_originalstake_{$ki}').value=this.value.replace(/,/g,'');\"
		            onblur=\"validateNotEmpty(this, 'Original Stake');
		                if(this.value){
		                    let num=parseFloat(this.value.replace(/,/g,'')); 
		                    if(!isNaN(num)){
		                        this.value=num%1===0?num.toLocaleString('en-US'):
		                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                    }
		                }
		                \" $disabled",
		            $existingoriginalstake
		        ) . "
		        
		        	<input style='display:none'
				        name='{$prefixType}_originalstake_{$ki}'
				        id='{$prefixType}_originalstake_{$ki}'
				        value='" . str_replace(',', '', $existingoriginalstake) . "' />
		        
		        </td>";
		
		        $str .= "
		         <td text-align:left; style='padding:3px;width:25%;text-align:left'>Winning Stake</td>
		        <td colspan = '3'>" . fw_input(
		            $prefixType . '_win_' . $ki .'_display',
		            "type='text' class='txt sum-win' id='{$prefixType}_win_{$ki}_display'
		            style='$inputStyle width:100px; min-width:100px; max-width:100px;text-align:right'
		            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
		                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
		                recalcTotals();calcGGR('{$prefixType}', {$ki}); document.getElementById('{$prefixType}_win_{$ki}').value=this.value.replace(/,/g,'');\"
		            onblur=\"validateNotEmpty(this, 'Winning Stake');
		                if(this.value){
		                    let num=parseFloat(this.value.replace(/,/g,'')); 
		                    if(!isNaN(num)){
		                        this.value=num%1===0?num.toLocaleString('en-US'):
		                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                    }
		                }
		               \" $disabled",
		            $existingWin
		        ) . "
		        	<input style='display:none'
				        name='{$prefixType}_win_{$ki}'
				        id='{$prefixType}_win_{$ki}'
				        value='" . str_replace(',', '', $existingWin) . "' />
		        </td></tr>";
		
		        $str .= "<tr>
		        <td style='padding:3px;width:25%;text-align:left'>Winnings</td>
		        <td colspan = '3'>" . fw_input(
		            $prefixType . '_winning_' . $ki .'_display',
		            "type='text' class='txt sum-winning levy_wininng' id='{$prefixType}_winning_{$ki}_display'
		            style='$inputStyle width:100px; min-width:100px; max-width:100px;text-align:right'
		            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
		                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
		                recalcTotals();calcGGR('{$prefixType}', {$ki});document.getElementById('{$prefixType}_winning_{$ki}').value=this.value.replace(/,/g,'');\"
		            onblur=\"
		            if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
		                if((this.value.match(/-/g)||[]).length>1 || 
		                    (this.value.includes('-') && this.value.indexOf('-')>0))
		                    this.value=this.value.replace(/-/g,'');
		                let val=parseFloat(this.value.replace(/,/g,''))||0;
		                let levyPercent=" . $levyPercentType . ";
		                let levy=val * levyPercent;
		                let el=document.getElementById('{$prefixType}_levy_ggr_{$ki}');
		                if(el){
		                    el.innerText = levy.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                }
		                validateNotEmpty(this, 'winning-out');
		                if(this.value){
		                    let num=parseFloat(this.value.replace(/,/g,'')); 
		                    if(!isNaN(num)){
		                        this.value=num%1===0?num.toLocaleString('en-US'):
		                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                    }
		                }
		                \" $disabled",
		            $existingwinning
		        ) . "
		        	<input style='display:none'
				        name='{$prefixType}_winning_{$ki}'
				        id='{$prefixType}_winning_{$ki}'
				        value='" . str_replace(',', '', $existingwinning) . "' />
		        </td>";
		
		        $str .= "
		        <td style='padding:3px;width:25%;text-align:left'>Adjustments</td>
		        <td colspan = '3'>" . fw_input(
		            $prefixType . '_adjustments_' . $ki .'_display',
		            "type='text' class='txt sum-adjustments' id='{$prefixType}_adjustments_{$ki}_display'
		            style='$inputStyle1 width:100px; min-width:100px; max-width:100px;text-align:right'
		            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
		                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
		                recalcTotals();document.getElementById('{$prefixType}_adjustments_{$ki}').value=this.value.replace(/,/g,'');\"
		            onblur=\"validateNotEmpty(this, 'adjustments');
		                if(this.value){
		                    let num=parseFloat(this.value.replace(/,/g,'')); 
		                    if(!isNaN(num)){
		                        this.value=num%1===0?num.toLocaleString('en-US'):
		                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                    }
		                }
		                \" $fieldreadonly", 
		            $existingadjustments
		        ) . "
		        
		        	<input style='display:none'
				        name='{$prefixType}_adjustments_{$ki}'
				        id='{$prefixType}_adjustments_{$ki}'
				        value='" . str_replace(',', '', $existingadjustments) . "' />
				        
		        </td></tr>";
		
		        $str .= "<tr>
		        <td style='padding:3px;width:25%;text-align:left'>GGR</td>
		        <td colspan = '3'>" . fw_input(
		            $prefixType . '_ggr_' . $ki .'_display',
		            "type='text' class='txt sum-ggr' id='{$prefixType}_ggr_{$ki}_display' data-type='{$type}'
		    						tabindex='-1'
		                          style=\"width:100px; min-width:100px; max-width:100px;
						            border:transparent;
						            text-align:right;
						            pointer-events:none;
						            user-select:none;
						            background:transparent;\"
		            oninput=\"this.value=this.value.replace(/[^0-9.-]/g,'');
		                recalcTotals();document.getElementById('{$prefixType}_ggr_{$ki}').value=this.value.replace(/,/g,'');\"
		            onblur=\"validateNotEmpty(this, 'GGR');
		                if(this.value){
		                    this.value=parseFloat(this.value.replace(/,/g,''))
		                    .toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                }
		                \"  $disabled",
		            $existingGgr
		        ) . "
		        
		            <input style='display:none'
				        name='{$prefixType}_ggr_{$ki}'
				        id='{$prefixType}_ggr_{$ki}'
				        value='" . str_replace(',', '', $existingGgr) . "' />
		        </td>";
		
				
		        $str .= "
		        <td style='padding:3px;width:25%;text-align:left'>Levy</td>
		        <td colspan = '3' id='{$prefixType}_levy_ggr_{$ki}' style='padding:3px;text-align:right;font-size:12px'>
		                    " . number_format($existingLevy, 2) . "
		                </td></tr>";
			
			}
			else if($type == 'SB' or $type == 'OTHER'){
				if($i == 1){
					$mode = 'Retail';
					$existingid = $existingLines[$systemName][$name][$type][$mode]['id'] ?? '';
				}
				else{
					$mode = 'Online';
					$existingid = $existingLines[$systemName][$name][$type][$mode]['id'] ?? '';
				}
				
		        $existingamountwagered = $existingLines[$systemName][$name][$type][$mode]['amountwagered'] ?? 0;
		        $existingwinningbetpaid = $existingLines[$systemName][$name][$type][$mode]['winningbetpaid'] ?? 0;
		        $existingadjustments = $existingLines[$systemName][$name][$type][$mode]['adjustments'] ?? '';
		        $existinggrossprofit = $existingLines[$systemName][$name][$type][$mode]['grossprofit'] ?? 0;
		        
		        $existingLevy = $existingLines[$systemName][$name][$type][$mode]['levypayable'] ?? 0;
		        
				$prefixType = "{$keyPrefix}_{$suffix}_{$mode}";
		        $str .= "
		            <input type='hidden' name='{$prefixType}_id_{$ki}' value='" . $existingid . "' />
		            <input type='hidden' name='{$keyPrefix}_name_{$ki}' value='" . htmlspecialchars($name) . "' />
		        ";
		
		        $str .= "<td colspan = '8' style='background:#002060;color:#fff;text-align:left;width:60px; min-width:60px; max-width:60px;'>$type ({$mode})</td></tr>";
		
		        $str .= "<tr>
		        <td style='text-align:left;padding:3px;width:25%;'>Amount Waged</td>
		        <td colspan = '3'>" . fw_input(
		            $prefixType . '_amountwagered_' . $ki .'_display', 
		            "type='text' class='txt sum-amountwagered' id='{$prefixType}_amountwagered_{$ki}_display' 
		            style='$inputStyle width:100px; min-width:100px; max-width:100px;text-align:right'
		            oninput=\"this.value=this.value.replace(/[^0-9.]/g,''); 
		                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
		                recalcTotals();calcGrossProfit('{$prefixType}', {$ki});document.getElementById('{$prefixType}_amountwagered_{$ki}').value=this.value.replace(/,/g,'');\"
		            onblur=\"validateNotEmpty(this, 'Amount wagered');
		                if(this.value){
		                    let num=parseFloat(this.value.replace(/,/g,''));
		                    if(!isNaN(num)){
		                        this.value=num%1===0?num.toLocaleString('en-US'):
		                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                    }
		                }
		                \" $disabled",
		            $existingamountwagered
		        ) . "
		        	<input style='display:none'
				        name='{$prefixType}_amountwagered_{$ki}'
				        id='{$prefixType}_amountwagered_{$ki}'
				        value='" . str_replace(',', '', $existingamountwagered) . "' />
		        </td>";
		
		        $str .= "
		         <td text-align:left; style='padding:3px;width:25%;text-align:left'>Winning Bet Paid</td>
		        <td colspan = '3'>" . fw_input(
		            $prefixType . '_winningbetpaid_' . $ki .'_display',
		            "type='text' class='txt sum-winningbetpaid' id='{$prefixType}_winningbetpaid_{$ki}_display'
		            style='$inputStyle width:100px; min-width:100px; max-width:100px;text-align:right'
		            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
		                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
		                recalcTotals();calcGrossProfit('{$prefixType}', {$ki});document.getElementById('{$prefixType}_winningbetpaid_{$ki}').value=this.value.replace(/,/g,'');\"
		            onblur=\"validateNotEmpty(this, 'Winning Bet Paid');
		                if(this.value){
		                    let num=parseFloat(this.value.replace(/,/g,'')); 
		                    if(!isNaN(num)){
		                        this.value=num%1===0?num.toLocaleString('en-US'):
		                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                    }
		                }
		                \" $disabled", 
		            $existingwinningbetpaid
		        ) . "
		        	<input style='display:none'
				        name='{$prefixType}_winningbetpaid_{$ki}'
				        id='{$prefixType}_winningbetpaid_{$ki}'
				        value='" . str_replace(',', '', $existingwinningbetpaid) . "' />
		        </td></tr>";
		
		        $str .= "<tr>
		        <td style='padding:3px;width:25%;text-align:left'>Adjustments</td>
		        <td colspan = '3'>" . fw_input(
		            $prefixType . '_adjustments_' . $ki .'_display',
		            "type='text' class='txt sum-adjs' id='{$prefixType}_adjustments_{$ki}_display'
		            style='$inputStyle1 width:100px; min-width:100px; max-width:100px;text-align:right'
		            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
		                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
		                recalcTotals();calcGGR('{$prefixType}', {$ki});document.getElementById('{$prefixType}_adjustments_{$ki}').value=this.value.replace(/,/g,'');\"
		            onblur=\"validateNotEmpty(this, 'Adjustments');
		                if(this.value){
		                    let num=parseFloat(this.value.replace(/,/g,'')); 
		                    if(!isNaN(num)){
		                        this.value=num%1===0?num.toLocaleString('en-US'):
		                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                    }
		                }
		                \" $fieldreadonly", 
		            $existingadjustments
		        ) . "
		        
		        	<input style='display:none'
				        name='{$prefixType}_adjustments_{$ki}'
				        id='{$prefixType}_adjustments_{$ki}'
				        value='" . str_replace(',', '', $existingadjustments) . "' />
		        </td>";
		
		        $str .= "
		        <td style='padding:3px;width:25%;text-align:left'>Gross profit</td>
		        <td colspan = '3'>" . fw_input(
		            $prefixType . '_grossprofit_' . $ki .'_display',
		            "type='text' class='txt sum-grossprofit' id='{$prefixType}_grossprofit_{$ki}_display'
		            style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right'
		            oninput=\"this.value=this.value.replace(/[^0-9.-]/g,'');
		                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
		                if((this.value.match(/-/g)||[]).length>1 || 
		                    (this.value.includes('-') && this.value.indexOf('-')>0))
		                    this.value=this.value.replace(/-/g,'');
		                let val=parseFloat(this.value.replace(/,/g,''))||0;
		                let levyPercent=" . $levyPercentType . ";
		                let levy=val * levyPercent;
		                let el=document.getElementById('{$prefixType}_levy_gross_{$ki}');
		                if(el){
		                    el.innerText = levy.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                }
		                recalcTotals();document.getElementById('{$prefixType}_grossprofit_{$ki}').value=this.value.replace(/,/g,'');\"
		            onblur=\"validateNotEmpty(this, 'grossprofit');
		                if(this.value){
		                    let num=parseFloat(this.value.replace(/,/g,'')); 
		                    if(!isNaN(num)){
		                        this.value=num%1===0?num.toLocaleString('en-US'):
		                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                    }
		                }
		                \" readonly $disabled", 
		            $existinggrossprofit
		        ) . "
		        
		        	<input style='display:none'
				        name='{$prefixType}_grossprofit_{$ki}'
				        id='{$prefixType}_grossprofit_{$ki}'
				        value='" . str_replace(',', '', $existinggrossprofit) . "' />
		            
		        </td></tr>";
		        
				
		        $str .= "<tr>
		        <td colspan = '4'></td>
		        <td style='padding:3px;width:25%;text-align:left'>Levy</td>
		        <td colspan = '3' id='{$prefixType}_levy_gross_{$ki}' style='padding:3px;text-align:right;font-size:12px'>
		                    " . number_format($existingLevy, 2) . "
		                </td></tr>";
			
				
			}
			
		}

    }
    
$str .= "
<tr style='color:#000;'>

    <td></td>
    <td></td>

    <td style='width:25%;padding:6px;text-align:left;font-size:13px'>
        Unclaimed
    </td>

    <td colspan='3'>
        <input type='text'
            name='new_unclaimed_0_dispaly'
            id='new_unclaimed_0_dispaly'
            class='txt sum-winning'
            value='".$data1['unclaimedggr']."'
            style='$inputStyle1 width:100px;
                   min-width:100px;
                   max-width:100px;
                   text-align:right'
            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
                     calculateUnclaimedLevy(this);
                     recalcTotals();\"
            onblur=\"if(this.value){
                this.value=parseFloat(this.value.replace(/,/g,''))
                .toLocaleString('en-US',{
                    minimumFractionDigits:2,
                    maximumFractionDigits:2
                });
            }
            document.getElementById('new_unclaimed_0').value=this.value.replace(/,/g,'');\"
            $fieldreadonly
        />
        
	    <input style='display:none'
	        name='new_unclaimed_0'
	        id='new_unclaimed_0'
	        value='" . str_replace(',', '', $data1['unclaimedggr']) . "' />
    </td>

    <td  style='width:25%;padding:6px;text-align:left;font-size:13px'>
        Levy
    </td>

    <td colspan='3'>
        <input type='text'
            name='new_unclaimed_levy_0_display'
            id='new_unclaimed_levy_0_display'
            class='txt'
            value='".$data1['unclaimedlevy']."'
            style='width:100px;
                   min-width:100px;
                   max-width:100px;
                   border:transparent;
                   text-align:right'
            readonly
            $disabled
        />
        
		 <input style='display:none'
		        name='new_unclaimed_levy_0'
		        id='new_unclaimed_levy_0'
		        value='" . str_replace(',', '', $data1['unclaimedlevy']) . "' />
        
    </td>

</tr>";
    
    }
}

	
	$str .= "<br><tr style='font-weight:bold;'>
				<td colspan='6'></td>
	            <td style='padding:5px;text-align:left;'><b>TOTAL</b></td>
	    		<td id='total_levy' style='text-align:left;padding:3px;text-align:right'>" . number_format($data1['total_levypayable'] ?? $totallevy, 2) . "</td>
	            
	        </tr>
	    </table>
		<br>
		<div style='font-size:13px;font-style:italic;margin-left:17px'>
		    <b>HR</b> – Horse Racing&nbsp;&nbsp;&nbsp;&nbsp;
		    <b>SB</b> – <i>Sports Betting (incl numbers)</i>&nbsp;&nbsp;&nbsp;&nbsp;
		    <b>adjustments</b> – Excess of Liability
		</div><br>";
    
	$str .= "
		
		<br>
		<div id='errorMsg' style='width:900px;margin:0 auto;font-size:14px;color:red;text-align:left;display:none;'></div>
		<div style='width:900px;margin:0 auto;font-size:14px;line-height:1.6;'>
		    <label style='display:flex;align-items:flex-start;gap:8px;cursor:pointer;'>
		        <input type='hidden' name='declaration' id='declaration' value='".$checkedAttr."' />
				<input type='checkbox'
				    name='declaration_display'
				    id='declaration_display'
				    value='1'
				    style='margin-top:4px;'
				    $checkedAttr $disabled
				    onchange=\"document.getElementById('declaration').value = this.checked ? 1 : 0;\"
				/>
		        <span>I declare that the particulars in this return are true and correct and agree to the approved systems and approvals in place by MER.</span>
		    </label>
		</div>
		
		<br>
		
		<table border=0 style='width:900px;margin:0 auto;font-size:14px;'>
		    <tr>
		        <td style='padding:5px;'>
			        <b>NAME:</b><br>
			
			        <input type='text' name='sign_name_display' id='sign_name_display' value='".$value."' class='txt' style='border:1px solid #000;' readonly $disabled
			            oninput=\"document.getElementById('sign_name').value=this.value;\"
			        />
			
			        <input type='hidden' name='sign_name' id='sign_name' value='".$value."' />
		        </td>
		    </tr>
		    <tr>
		    <td style='padding:5px;'>
		        <b>CAPACITY:</b><br>
			        <input type='text'
			            name='sign_capacity_display'
			            id='sign_capacity_display'
			            value='".($data1['capacity'] ?? "")."'
			            class='txt'
			            style='border:1px solid #000;'
			            $disabled
			            oninput=\"document.getElementById('sign_capacity').value=this.value;\"
			        />
			
			        <input type='hidden'
			            name='sign_capacity'
			            id='sign_capacity'
			            value='".($data1['capacity'] ?? "")."'
			        />
		        </td>
		    </tr>
		    <tr>
		        <td colspan=3 style='padding:5px;'>
			        <b>DATE:</b><br>
			
			        <input type='date'
			            name='sign_date_display'
			            id='sign_date_display'
			            value='".(isset($data1['date']) 
			                ? date('Y-m-d', strtotime($data1['date'])) 
			                : date('Y-m-d'))."'
			            class='txt'
			            style='border:1px solid #000;'
			            $disabled
			            onchange=\"document.getElementById('sign_date').value=this.value;\"
			        />
			
			        <input type='hidden'
			            name='sign_date'
			            id='sign_date'
			            value='".(isset($data1['date']) 
			                ? date('Y-m-d', strtotime($data1['date'])) 
			                : date('Y-m-d'))."'
			        />
		        </td>
		    </tr>
		</table>
		
		<br>
		
		<div style='text-align:center;'>";
		if ($fieldreadonly != 'disabled') {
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
		
		    let originalstake = parseFloat(
		        (document.getElementById(prefixType + '_originalstake_' + ki +'_display')?.value || '0')
		        .replace(/,/g, '')
		    ) || 0;
		
		    let win = parseFloat(
		        (document.getElementById(prefixType + '_win_' + ki +'_display')?.value || '0')
		        .replace(/,/g, '')
		    ) || 0;
		
		    let winning = parseFloat(
		        (document.getElementById(prefixType + '_winning_' + ki +'_display')?.value || '0')
		        .replace(/,/g, '')
		    ) || 0;
		
		    let ggr = 0;
		
		    let ggrEl = document.getElementById(prefixType + '_ggr_' + ki +'_display');
		    if (!ggrEl) return;
		
		    // HR → Winning Stake - winning
		    if (ggrEl.dataset.type === 'HR') {
		        ggr = winning - win;
		    }
		
		    // Set value ONLY (rest handled by existing oninput)
		    ggrEl.value = ggr.toFixed(2);
		
		    // Trigger existing oninput logic of GGR field
		    ggrEl.dispatchEvent(new Event('input'));
		}
		function calcGrossProfit(prefixType, ki) {
		
		    let amountwagered = parseFloat(
		        (document.getElementById(prefixType + '_amountwagered_' + ki +'_display')?.value || '0')
		        .replace(/,/g, '')
		    ) || 0;
		
		    let winningbetpaid = parseFloat(
		        (document.getElementById(prefixType + '_winningbetpaid_' + ki +'_display')?.value || '0')
		        .replace(/,/g, '')
		    ) || 0;
		
		    let agrossprofit = 0;
		
		    let agrossprofitEl = document.getElementById(prefixType + '_grossprofit_' + ki +'_display');
		    if (!agrossprofitEl) return;
		
		    if (agrossprofitEl) {
		        agrossprofit = amountwagered - winningbetpaid;
		    }
		
		    // Set value ONLY (rest handled by existing oninput)
		    agrossprofitEl.value = agrossprofit.toFixed(2);
		
		    // Trigger existing oninput logic of GGR field
		    agrossprofitEl.dispatchEvent(new Event('input'));
		}
		
function recalcTotals() {

    let totaloriginalstake = 0,
        totalWin = 0,
        totalwinning = 0,
        totaladjustments = 0,
        totalGgr = 0,
        totalLevy = 0;

    // Levy %
    const levyPercentHorseRacing = parseFloat(".$levyPercentHorseRacing.") || 0;
    const levyPercentSport       = parseFloat(".$levyPercentSport.") || 0;
    const levyPercentunclaimed   = parseFloat(".$levyPercentunclaimed.") || 0;

    // Helper
    const val = n => parseFloat(String(n).replace(/,/g, '').trim()) || 0;

    // Original Stake
    document.querySelectorAll('.sum-originalstake').forEach(i => {
        totaloriginalstake += val(i.value);
    });

    // Winning Stake
    document.querySelectorAll('.sum-win').forEach(i => {
        totalWin += val(i.value);
    });
    
    //GGR
    document.querySelectorAll('.sum-ggr').forEach(i => {
        totalGgr += val(i.value);
    });

    // Winnings
    document.querySelectorAll('.sum-winning').forEach(i => {
        totalwinning += val(i.value);
    });

    // Adjustments
    document.querySelectorAll('.sum-adjustments').forEach(i => {
        totaladjustments += val(i.value);
    });


    document.querySelectorAll('.levy_wininng').forEach(input => {

        let WinningsVal = val(input.value);

        let levyPercent = input.id.includes('_hr_')
            ? levyPercentHorseRacing
            : levyPercentSport;

        let levyAmount = WinningsVal * (levyPercent / 100);

        // Levy field id
        let levyEl = document.getElementById(
            input.id.replace('_winning__', '_levy_ggr_')
        );

        if (levyEl) {
            levyEl.innerText = levyAmount.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        totalLevy += levyAmount;
    });


    document.querySelectorAll('.sum-grossprofit').forEach(input => {

        let grossVal = val(input.value);

        let levyPercent = input.id.includes('_hr_')
            ? levyPercentHorseRacing
            : levyPercentSport;

        let levyAmount = grossVal * (levyPercent / 100);

        // Levy field id
        let levyEl = document.getElementById(
            input.id.replace('_grossprofit_', '_levy_gross_')
        );

        if (levyEl) {
            levyEl.innerText = levyAmount.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        totalLevy += levyAmount;
    });


    let unclaimedInput = document.getElementById('new_unclaimed_0_dispaly');

    let unclaimed = unclaimedInput
        ? val(unclaimedInput.value)
        : 0;

    let unclaimedLevy =
        unclaimed * (levyPercentunclaimed / 100);

    // Update unclaimed levy field
    let unclaimedLevyField =
        document.getElementById('new_unclaimed_levy_0_display');

    if (unclaimedLevyField) {

        unclaimedLevyField.value =
            unclaimedLevy.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
    }
    
    let unclaimedLevyField1 =
        document.getElementById('new_unclaimed_levy_0');

    if (unclaimedLevyField1) {

        unclaimedLevyField1.value =
            unclaimedLevy.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
    }

    totalLevy += unclaimedLevy;


    let total_originalstake =
        document.getElementById('total_originalstake');

    if (total_originalstake) {
        total_originalstake.innerText =
            totaloriginalstake.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
    }


    let total_win =
        document.getElementById('total_win');

    if (total_win) {
        total_win.innerText =
            totalWin.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
    }


    let total_winning =
        document.getElementById('total_winning');

    if (total_winning) {
        total_winning.innerText =
            totalwinning.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
    }


    let total_adjustments =
        document.getElementById('total_adjustments');

    if (total_adjustments) {
        total_adjustments.innerText =
            totaladjustments.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
    }


    let total_ggr =
        document.getElementById('total_ggr');

    if (total_ggr) {
        total_ggr.innerText =
            totalGgr.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
    }


    let total_levy =
        document.getElementById('total_levy');

    if (total_levy) {
        total_levy.innerText =
            totalLevy.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
    }
}



	function validateForm() {
		var name = document.getElementsByName('sign_name')[0].value.trim();
        var capacity = document.getElementsByName('sign_capacity')[0].value.trim();
        var date = document.getElementsByName('sign_date')[0].value.trim();
        var checkbox = document.getElementsByName('declaration_display')[0].checked;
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
    
 //   function validateNotEmpty(input, fieldName) {
	//     const errorDiv = document.getElementById('errorDiv');
	//     if (input.value.trim() === '') {
	//         errorDiv.textContent = fieldName + ' field cannot be empty!';
	//         input.style.borderColor = 'red';
	//     } else {
	//         errorDiv.textContent = '';
	//         input.style.borderColor = 'gray';
	//     }
	// }
	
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



<!-- new changes -->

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

	if ($recordstatus == "Open" && ($uploadtype === 'Excel' || trim($uploadtype) === "")) {
	    $fieldreadonly = "";
	} else {
	    $fieldreadonly = "disabled";
	}
	
	if ($uploadtype == 'Excel') {
	    $disabled = "disabled";
	    $inputStyle .= "border:transparent;";
	}
	else{
		if (($recordstatus == "Open") && ($_SESSION['user_entitytype'] == "Sole Proprietor" ||$_SESSION['user_entitytype'] == "Company Manager" ||      $_SESSION['user_entitytype'] == "Consultant") ) {
		     $disabled = "";
		     $inputStyle .= "box-shadow: inset 0 0 3px #B2BEB5;";
		}
	}
    
    if ($fieldreadonly != "disabled") {
    	$inputStyle1 .= "box-shadow: inset 0 0 3px #B2BEB5;";
	} else {
	    $inputStyle1 .= "border:transparent;";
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
	    $existingLines = [];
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
$total_winning       = 0;
$total_win           = 0;
$total_adjustments   = 0;
$total_originalstake = 0;
$total_ggr           = 0;
$total_levy          = 0;

$typesList = ['HR', 'SB', 'OTHER'];
$modesList = ['Retail', 'Online'];

foreach ($typesList as $type) {

    $suffix = strtolower($type);

    foreach ($modesList as $mode) {

        if ($type == 'HR') {
            $pattern = "/{$suffix}_{$mode}_originalstake_\\d+$/i";
        } else {
            $pattern = "/{$suffix}_{$mode}_amountwagered_\\d+$/i";
        }

        $matchedKeys = preg_grep(
            $pattern,
            array_keys($_POSTDATA)
        );

        foreach ($matchedKeys as $fieldKey) {

            preg_match('/_(\d+)$/', $fieldKey, $matches);

            $ki = $matches[1];

            preg_match(
                '/^(.*?)_' . $suffix . '_' . $mode . '_/i',
                $fieldKey,
                $prefixMatch
            );

            $keyPrefix = $prefixMatch[1] ?? '';


                $originalstake = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_originalstake_{$ki}"] ?? 0));

                $win = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_win_{$ki}"] ?? 0));

                $winning = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_winning_{$ki}"] ?? 0));

                $adjustments = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_adjustments_{$ki}"] ?? 0));

                $ggr = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_ggr_{$ki}"] ?? 0));

                $amountwagered = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_amountwagered_{$ki}"] ?? 0));

                $winningbetpaid = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_winningbetpaid_{$ki}"] ?? 0));

                $grossprofit = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_grossprofit_{$ki}"] ?? 0));

			if ($type === 'HR') {
			
			    $levyPercentType = $levyPercentHorseRacing;
			
			    $levy1 = round(
			        $ggr * ($levyPercentType / 100),
			        2
			    );
			    
			    $total_levy          += $levy1;
			
			} else{
			
			    $levyPercentType = $levyPercentSport;
			
			    $levy2 = round(
			        $grossprofit * ($levyPercentType / 100),
			        2
			    );
			    
			    $total_levy += $levy2;
			}

            $total_originalstake += $originalstake;
            $total_win           += $win;
            $total_winning       += $winning;
            $total_adjustments   += $adjustments;
            $total_ggr           += $ggr;

        }
    }
}
$unclaimedggr = floatval(
    str_replace(',', '', $_POSTDATA['new_unclaimed_0'] ?? 0)
);

$unclaimedlevy = floatval(
    str_replace(',', '', $_POSTDATA['new_unclaimed_levy_0'] ?? 0)
);

$total_winning += $unclaimedggr;
$total_levy    += $unclaimedlevy;

$total_levy = number_format($total_levy, 2, '.', '');

$dsHeader = [

    'recordtype' => "Remittances Declarations",
    'license_no' => $licensee_val,
    'industry'   => $industry,
    'month'      => $month_val,
    'name'       => $_POSTDATA['sign_name'] ?? '',
    'capacity'   => $_POSTDATA['sign_capacity'] ?? '',
    'date'       => $_POSTDATA['sign_date'] ?? '',
    'checkbox'   => isset($_POSTDATA['declaration']) ? 1 : 0,
    'total_grossgambling_cash' => $total_originalstake,
    'total_grossgambling_cems' => $total_ggr,
    'total_levypayable' => $total_levy,
    'winningstake' => $total_win,
    'payout_total' => $total_winning,
    'unclaimedggr' => $unclaimedggr,
    'unclaimedlevy'=> $unclaimedlevy,
    'custrefno'    => $custrefno,
    'status'     => 'Active',
    'linkedid'   => $_REQUEST['hid'] ?? '',

    'linkedto'   => "_pb_remittancehead"
];

if ($existingId) {

    $dsHeader['id'] = $existingId;
    
    if ($existingId) {
        $dsRemit = [
            'id' => $_REQUEST['hid'],
            'levies_amount' => $total_levy,
            'declaration_status' => "Submitted"
        ];
        // updateRecord($dsRemit, "_pb_remittancehead");
    }
    
    // updateRecord($dsHeader,"_pb_gambling_declarartions");

} else {

    if (!empty($_REQUEST['hid'])) {

        $dsRemit = [];
        $dsRemit['id'] = $_REQUEST['hid'];
        $dsRemit['levies_amount'] = $total_levy;
        $dsRemit['declaration_status'] = "Submitted";

        updateRecord($dsRemit,"_pb_remittancehead");
    }
    // insertRecord($dsHeader, "_pb_gambling_declarartions");
    $lastinsertedid = $_SESSION['lastinsertedid'];

    $k++;
}


    $total_originalstake = 0;
    $total_win           = 0;
    $total_winning       = 0;
    $total_adjustments   = 0;
    $total_ggr           = 0;
    $total_levy          = 0;

    $slno = 1;
    $l    = 0;

    $typesList = ['HR', 'SB', 'OTHER'];
    $modesList = ['Retail', 'Online'];

    foreach ($typesList as $type) {


        $suffix = strtolower($type);

        foreach ($modesList as $mode) {

            if ($type == 'HR') {
                $pattern = "/{$suffix}_{$mode}_originalstake_\\d+$/i";
            } else {
                $pattern = "/{$suffix}_{$mode}_amountwagered_\\d+$/i";
            }

            $matchedKeys = preg_grep(
                $pattern,
                array_keys($_POSTDATA)
            );
            
            foreach ($matchedKeys as $fieldKey) {

                preg_match('/_(\d+)$/', $fieldKey, $matches);

                $ki = $matches[1];

                preg_match(
                    '/^(.*?)_' . $suffix . '_' . $mode . '_/i',
                    $fieldKey,
                    $prefixMatch
                );

                $keyPrefix = $prefixMatch[1] ?? '';

                $detailsName = $_POSTDATA["{$keyPrefix}_name_{$ki}"] ?? '';

                $licenseePremises = trim(
                    $_POSTDATA["{$keyPrefix}_{$suffix}_premises_input_{$ki}"] ?? ''
                );

                $systemName = $_POSTDATA["{$keyPrefix}_{$suffix}_system_{$ki}"] ?? '';
                $prefixType = "{$keyPrefix}_{$suffix}_{$mode}";
                
					$row_id_key = "{$prefixType}_id_{$ki}";
					$existingIdForRow = $_POSTDATA[$row_id_key] ?? '';
                    
                    $originalstake = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_originalstake_{$ki}"] ?? 0));

                    $win = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_win_{$ki}"] ?? 0));

                    $winning = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_winning_{$ki}"] ?? 0));

                    $adjustments = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_adjustments_{$ki}"] ?? 0));

                    $ggr = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_ggr_{$ki}"] ?? 0));

                    $amountwagered = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_amountwagered_{$ki}"] ?? 0));

                    $winningbetpaid = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_winningbetpaid_{$ki}"] ?? 0));

                    $grossprofit = floatval(str_replace(',','',$_POSTDATA["{$keyPrefix}_{$suffix}_{$mode}_grossprofit_{$ki}"] ?? 0));
                    
                    $unclaimedggr = floatval(str_replace(',','',$_POSTDATA["new_unclaimed_{$ki}"] ?? 0));

				    $unclaimedlevy = floatval(str_replace(',','',$_POSTDATA["new_unclaimed_levy_{$ki}"] ?? 0));


                // if (
                //     $originalstake == 0 &&
                //     $win == 0 &&
                //     $winning == 0 &&
                //     $adjustments == 0 &&
                //     $ggr == 0
                // ) {
                //     continue;
                // }

				if ($type === 'HR') {
				
				    $levyPercentType = $levyPercentHorseRacing;
				
				    $levypayable = round(
				        $ggr * ($levyPercentType / 100),
				        2
				    );
				
				    $total_levy += $levypayable;
				
				} else {
				
				    $levyPercentType = $levyPercentSport;
				
				    $levypayable = round(
				        $grossprofit * ($levyPercentType / 100),
				        2
				    );
				
				    $total_levy += $levypayable;
				}

                $total_originalstake += $originalstake;
                $total_win           += $win;
                $total_winning       += $winning;
                $total_adjustments   += $adjustments;
                $total_ggr           += $ggr;

                $dsLine = [
                	
                    'details'          => $detailsName,
                    'txt1'             => $type,
                    'txt2'             => $mode,
                    'originalstake'    => $originalstake,
                    'winningstake'     => $win,
                    'winning'          => $winning,
                    'adjustments'      => $adjustments,
                    'amountwagered'    => $amountwagered,
                    'winningbetpaid'   => $winningbetpaid,
                    'grossprofit'      => $grossprofit,
                    'grossgambling2'   => $ggr,
                    'levypayable'      => $levypayable,
                    'slno'             => $slno,
                    'wageringsystem'   => $systemName,
                    'licenseepremesis' => $licenseePremises,
                    'recordtype'       => "Remittances Declarations Lines",
                    'linkedid'         => $_REQUEST['hid'] ?? null,
                    'linkedto'         => "_pb_remittancehead",
                    'status'           => 'Active'
                ];
				if ($existingId) {
				
				    $dsLine['id'] = $existingIdForRow;

				    updateRecord($dsLine, "_pb_gambling_declarartions_lines");
				
				} else {
					// printr($dsLine);
				    // insertRecord($dsLine, "_pb_gambling_declarartions_lines");
				}
                $slno++;
                $l++;
            }
        }
    }

    $total_ggr  += $unclaimedggr;
    $total_levy += $unclaimedlevy;
    if ($l > 0 && !empty($_REQUEST['hid'])) {

        updateRecord([
            'id' => $_REQUEST['hid'],
            'levies_amount' => $total_levy,
            'declaration_status' => "Submitted"
        ], "_pb_remittancehead");

        $_SESSION['postbackMsg'] =
            "Declaration Submitted Successfully";

        fw_output(
            // "<script>parent.frames['listf'].location.reload();</script>",
            "script"
        );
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
			$mode     = $row['txt2'] ?? '';
			
			$existingLines[$system][$premises][$type][$mode] = $row;
	    }
	}

    $checkbox = $hdr['checkbox'] ?? 0;
    $checkedAttr = ($checkbox == 1) ? "checked" : "";

    $imgeattachdata = getValueForPS("selrec att.encfilename from _pb_attachments att inner join _pb_setup setup on setup.id = att.linkedid and setup.status='Active' where att.subject='Declarations logo' ");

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


	$str .= "
	<div id=\"errorDiv\" style=\"color:red;font-weight:bold;margin-top:10px;\"></div>
	<table id='declarationTable' border=1 style='border-collapse:collapse;border-color:#000;width:900px;margin:0 auto;font-size:14px;text-align:center;border:2px solid black;'>
	    <tr style='background:#002060;color:#fff;'>
	        <th style='padding:5px;text-align:center;width:110px;'>Branch</th>
	        <th style='padding:5px;text-align:center;width:150px;'>Wagering System</th>
	        <th colspan = '7' style='padding:5px;text-align:center'>Details</th>
	    </tr>";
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
    // $systems = ['BetNova','Nova'];
    
foreach ($systems as $systemName) {

    $systemPrinted = false;

    foreach (['HR', 'SB', 'OTHER'] as $typeIndex => $type) {

        $suffix = strtolower($type);
        $prefixType = "{$keyPrefix}_{$suffix}";

        $Licenseepremesis = $existingLines[$systemName][$name][$type]['licenseepremesis'] ?? '';

        $levyPercentType = isset($levyPercentMap[$type]) ? ($levyPercentMap[$type] / 100) : 0;

        $ki++;

			$branchRowspan =24;
            if (!$firstPremisesPrinted) {
                $str .= "<tr><td rowspan='{$branchRowspan}'>{$branchName}</td>";
                $firstPremisesPrinted = true;
            }
			
            if (!$systemPrinted) {
                $str .= "<td rowspan='24'>{$systemName}</td>";
                $systemPrinted = true;
            }
            
		$str .= "<input type='hidden' 
            name='{$prefixType}_system_{$ki}' 
            value='" . htmlspecialchars($systemName) . "' />";
		
        $str .= "<input type='hidden' 
                        name='{$prefixType}_premises_input_{$ki}' 
                        class='txt autoFill-{$repeat}' 
                        value='" . htmlspecialchars($branchName) . "' />";
		for($i = 1;$i<=2;$i++){
			if($type == 'HR'){
				if($i == 1){
					$mode = 'Retail';
					$existingid = $existingLines[$systemName][$name][$type][$mode]['id'] ?? '';
				}else{
					$mode = 'Online';
					$existingid = $existingLines[$systemName][$name][$type][$mode]['id'] ?? '';
				}

				$existingoriginalstake = $existingLines[$systemName][$name][$type][$mode]['originalstake'] ?? '';
		        $existingWin = $existingLines[$systemName][$name][$type][$mode]['winningstake'] ?? '';
		        $existingwinning = $existingLines[$systemName][$name][$type][$mode]['winning'] ?? '';
		        $existingadjustments = $existingLines[$systemName][$name][$type][$mode]['adjustments'] ?? '';
		        $existingGgr = number_format($existingLines[$systemName][$name][$type][$mode]['grossgambling2'] ?? 0, 2);
		        $existingLevy = $existingLines[$systemName][$name][$type][$mode]['levypayable'] ?? 0;
		        
				$prefixType = "{$keyPrefix}_{$suffix}_{$mode}";

		        $str .= "
		            <input type='hidden' name='{$prefixType}_id_{$ki}' value='" . $existingid . "' />
		            <input type='hidden' name='{$keyPrefix}_name_{$ki}' value='" . htmlspecialchars($name) . "' />
		        ";
		        
		        $str .= "<td colspan = '8' style='background:#002060;color:#fff;text-align:left;width:60px; min-width:60px; max-width:60px;'>$type ({$mode})</td></tr>";
		
		        $str .= "<tr>
		        <td style='text-align:left;padding:3px;width:25%;'>Original Stake</td>
		        <td colspan = '3'>" . fw_input(
		            $prefixType . '_originalstake_' . $ki .'_display',
		            "type='text' class='txt sum-originalstake' id='{$prefixType}_originalstake_{$ki}_display' 
		            style='$inputStyle width:100px; min-width:100px; max-width:100px;text-align:right'
		            oninput=\"this.value=this.value.replace(/[^0-9.]/g,''); 
		                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
		                recalcTotals();calcGGR('{$prefixType}', {$ki});document.getElementById('{$prefixType}_originalstake_{$ki}').value=this.value.replace(/,/g,'');\"
		            onblur=\"validateNotEmpty(this, 'Original Stake');
		                if(this.value){
		                    let num=parseFloat(this.value.replace(/,/g,'')); 
		                    if(!isNaN(num)){
		                        this.value=num%1===0?num.toLocaleString('en-US'):
		                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                    }
		                }
		                \" $disabled",
		            $existingoriginalstake
		        ) . "
		        
		        	<input style='display:none'
				        name='{$prefixType}_originalstake_{$ki}'
				        id='{$prefixType}_originalstake_{$ki}'
				        value='" . str_replace(',', '', $existingoriginalstake) . "' />
		        
		        </td>";
		
		        $str .= "
		         <td text-align:left; style='padding:3px;width:25%;text-align:left'>Winning Stake</td>
		        <td colspan = '3'>" . fw_input(
		            $prefixType . '_win_' . $ki .'_display',
		            "type='text' class='txt sum-win' id='{$prefixType}_win_{$ki}_display'
		            style='$inputStyle width:100px; min-width:100px; max-width:100px;text-align:right'
		            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
		                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
		                recalcTotals();calcGGR('{$prefixType}', {$ki}); document.getElementById('{$prefixType}_win_{$ki}').value=this.value.replace(/,/g,'');\"
		            onblur=\"validateNotEmpty(this, 'Winning Stake');
		                if(this.value){
		                    let num=parseFloat(this.value.replace(/,/g,'')); 
		                    if(!isNaN(num)){
		                        this.value=num%1===0?num.toLocaleString('en-US'):
		                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                    }
		                }
		               \" $disabled",
		            $existingWin
		        ) . "
		        	<input style='display:none'
				        name='{$prefixType}_win_{$ki}'
				        id='{$prefixType}_win_{$ki}'
				        value='" . str_replace(',', '', $existingWin) . "' />
		        </td></tr>";
		
		        $str .= "<tr>
		        <td style='padding:3px;width:25%;text-align:left'>Winnings</td>
		        <td colspan = '3'>" . fw_input(
		            $prefixType . '_winning_' . $ki .'_display',
		            "type='text' class='txt sum-winning' id='{$prefixType}_winning_{$ki}_display'
		            style='$inputStyle width:100px; min-width:100px; max-width:100px;text-align:right'
		            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
		                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
		                recalcTotals();calcGGR('{$prefixType}', {$ki});document.getElementById('{$prefixType}_winning_{$ki}').value=this.value.replace(/,/g,'');\"
		            onblur=\"validateNotEmpty(this, 'winning-out');
		                if(this.value){
		                    let num=parseFloat(this.value.replace(/,/g,'')); 
		                    if(!isNaN(num)){
		                        this.value=num%1===0?num.toLocaleString('en-US'):
		                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                    }
		                }
		                \" $disabled",
		            $existingwinning
		        ) . "
		        	<input style='display:none'
				        name='{$prefixType}_winning_{$ki}'
				        id='{$prefixType}_winning_{$ki}'
				        value='" . str_replace(',', '', $existingwinning) . "' />
		        </td>";
		
		        $str .= "
		        <td style='padding:3px;width:25%;text-align:left'>Adjustments</td>
		        <td colspan = '3'>" . fw_input(
		            $prefixType . '_adjustments_' . $ki .'_display',
		            "type='text' class='txt sum-adjustments' id='{$prefixType}_adjustments_{$ki}_display'
		            style='$inputStyle1 width:100px; min-width:100px; max-width:100px;text-align:right'
		            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
		                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
		                recalcTotals();document.getElementById('{$prefixType}_adjustments_{$ki}').value=this.value.replace(/,/g,'');\"
		            onblur=\"validateNotEmpty(this, 'adjustments');
		                if(this.value){
		                    let num=parseFloat(this.value.replace(/,/g,'')); 
		                    if(!isNaN(num)){
		                        this.value=num%1===0?num.toLocaleString('en-US'):
		                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                    }
		                }
		                \" $fieldreadonly", 
		            $existingadjustments
		        ) . "
		        
		        	<input style='display:none'
				        name='{$prefixType}_adjustments_{$ki}'
				        id='{$prefixType}_adjustments_{$ki}'
				        value='" . str_replace(',', '', $existingadjustments) . "' />
				        
		        </td></tr>";
		
		        $str .= "<tr>
		        <td style='padding:3px;width:25%;text-align:left'>GGR</td>
		        <td colspan = '3'>" . fw_input(
		            $prefixType . '_ggr_' . $ki .'_display',
		            "type='text' class='txt sum-ggr' id='{$prefixType}_ggr_{$ki}_display' data-type='{$type}'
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
		                let el=document.getElementById('{$prefixType}_levy_ggr_{$ki}');
		                if(el){
		                    el.innerText = levy.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                }
		                recalcTotals();document.getElementById('{$prefixType}_ggr_{$ki}').value=this.value.replace(/,/g,'');\"
		            onblur=\"validateNotEmpty(this, 'GGR');
		                if(this.value){
		                    this.value=parseFloat(this.value.replace(/,/g,''))
		                    .toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                }
		                \"  $disabled",
		            $existingGgr
		        ) . "
		        
		            <input style='display:none'
				        name='{$prefixType}_ggr_{$ki}'
				        id='{$prefixType}_ggr_{$ki}'
				        value='" . str_replace(',', '', $existingGgr) . "' />
		        </td>";
		
				
		        $str .= "
		        <td style='padding:3px;width:25%;text-align:left'>Levy</td>
		        <td colspan = '3' id='{$prefixType}_levy_ggr_{$ki}' style='padding:3px;text-align:right;font-size:12px'>
		                    " . number_format($existingLevy, 2) . "
		                </td></tr>";
			
			}
			else if($type == 'SB' or $type == 'OTHER'){
				if($i == 1){
					$mode = 'Retail';
					$existingid = $existingLines[$systemName][$name][$type][$mode]['id'] ?? '';
				}
				else{
					$mode = 'Online';
					$existingid = $existingLines[$systemName][$name][$type][$mode]['id'] ?? '';
				}
				
		        $existingamountwagered = $existingLines[$systemName][$name][$type][$mode]['amountwagered'] ?? 0;
		        $existingwinningbetpaid = $existingLines[$systemName][$name][$type][$mode]['winningbetpaid'] ?? 0;
		        $existingadjustments = $existingLines[$systemName][$name][$type][$mode]['adjustments'] ?? '';
		        $existinggrossprofit = $existingLines[$systemName][$name][$type][$mode]['grossprofit'] ?? 0;
		        
		        $existingLevy = $existingLines[$systemName][$name][$type][$mode]['levypayable'] ?? 0;
		        
				$prefixType = "{$keyPrefix}_{$suffix}_{$mode}";
		        $str .= "
		            <input type='hidden' name='{$prefixType}_id_{$ki}' value='" . $existingid . "' />
		            <input type='hidden' name='{$keyPrefix}_name_{$ki}' value='" . htmlspecialchars($name) . "' />
		        ";
		
		        $str .= "<td colspan = '8' style='background:#002060;color:#fff;text-align:left;width:60px; min-width:60px; max-width:60px;'>$type ({$mode})</td></tr>";
		
		        $str .= "<tr>
		        <td style='text-align:left;padding:3px;width:25%;'>Amount Waged</td>
		        <td colspan = '3'>" . fw_input(
		            $prefixType . '_amountwagered_' . $ki .'_display', 
		            "type='text' class='txt sum-amountwagered' id='{$prefixType}_amountwagered_{$ki}_display' 
		            style='$inputStyle width:100px; min-width:100px; max-width:100px;text-align:right'
		            oninput=\"this.value=this.value.replace(/[^0-9.]/g,''); 
		                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
		                recalcTotals();calcGrossProfit('{$prefixType}', {$ki});document.getElementById('{$prefixType}_amountwagered_{$ki}').value=this.value.replace(/,/g,'');\"
		            onblur=\"validateNotEmpty(this, 'Amount wagered');
		                if(this.value){
		                    let num=parseFloat(this.value.replace(/,/g,''));
		                    if(!isNaN(num)){
		                        this.value=num%1===0?num.toLocaleString('en-US'):
		                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                    }
		                }
		                \" $disabled",
		            $existingamountwagered
		        ) . "
		        	<input style='display:none'
				        name='{$prefixType}_amountwagered_{$ki}'
				        id='{$prefixType}_amountwagered_{$ki}'
				        value='" . str_replace(',', '', $existingamountwagered) . "' />
		        </td>";
		
		        $str .= "
		         <td text-align:left; style='padding:3px;width:25%;text-align:left'>Winning Bet Paid</td>
		        <td colspan = '3'>" . fw_input(
		            $prefixType . '_winningbetpaid_' . $ki .'_display',
		            "type='text' class='txt sum-winningbetpaid' id='{$prefixType}_winningbetpaid_{$ki}_display'
		            style='$inputStyle width:100px; min-width:100px; max-width:100px;text-align:right'
		            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
		                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
		                recalcTotals();calcGrossProfit('{$prefixType}', {$ki});document.getElementById('{$prefixType}_winningbetpaid_{$ki}').value=this.value.replace(/,/g,'');\"
		            onblur=\"validateNotEmpty(this, 'Winning Bet Paid');
		                if(this.value){
		                    let num=parseFloat(this.value.replace(/,/g,'')); 
		                    if(!isNaN(num)){
		                        this.value=num%1===0?num.toLocaleString('en-US'):
		                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                    }
		                }
		                \" $disabled", 
		            $existingwinningbetpaid
		        ) . "
		        	<input style='display:none'
				        name='{$prefixType}_winningbetpaid_{$ki}'
				        id='{$prefixType}_winningbetpaid_{$ki}'
				        value='" . str_replace(',', '', $existingwinningbetpaid) . "' />
		        </td></tr>";
		
		        $str .= "<tr>
		        <td style='padding:3px;width:25%;text-align:left'>Adjustments</td>
		        <td colspan = '3'>" . fw_input(
		            $prefixType . '_adjustments_' . $ki .'_display',
		            "type='text' class='txt sum-adjs' id='{$prefixType}_adjustments_{$ki}_display'
		            style='$inputStyle1 width:100px; min-width:100px; max-width:100px;text-align:right'
		            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
		                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
		                recalcTotals();calcGGR('{$prefixType}', {$ki});document.getElementById('{$prefixType}_adjustments_{$ki}').value=this.value.replace(/,/g,'');\"
		            onblur=\"validateNotEmpty(this, 'Adjustments');
		                if(this.value){
		                    let num=parseFloat(this.value.replace(/,/g,'')); 
		                    if(!isNaN(num)){
		                        this.value=num%1===0?num.toLocaleString('en-US'):
		                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                    }
		                }
		                \" $fieldreadonly", 
		            $existingadjustments
		        ) . "
		        
		        	<input style='display:none'
				        name='{$prefixType}_adjustments_{$ki}'
				        id='{$prefixType}_adjustments_{$ki}'
				        value='" . str_replace(',', '', $existingadjustments) . "' />
		        </td>";
		
		        $str .= "
		        <td style='padding:3px;width:25%;text-align:left'>Gross profit</td>
		        <td colspan = '3'>" . fw_input(
		            $prefixType . '_grossprofit_' . $ki .'_display',
		            "type='text' class='txt sum-grossprofit' id='{$prefixType}_grossprofit_{$ki}_display'
		            style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right'
		            oninput=\"this.value=this.value.replace(/[^0-9.-]/g,'');
		                if((this.value.match(/\\./g)||[]).length>1)this.value=this.value.slice(0,-1);
		                if((this.value.match(/-/g)||[]).length>1 || 
		                    (this.value.includes('-') && this.value.indexOf('-')>0))
		                    this.value=this.value.replace(/-/g,'');
		                let val=parseFloat(this.value.replace(/,/g,''))||0;
		                let levyPercent=" . $levyPercentType . ";
		                let levy=val * levyPercent;
		                let el=document.getElementById('{$prefixType}_levy_gross_{$ki}');
		                if(el){
		                    el.innerText = levy.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                }
		                recalcTotals();document.getElementById('{$prefixType}_grossprofit_{$ki}').value=this.value.replace(/,/g,'');\"
		            onblur=\"validateNotEmpty(this, 'grossprofit');
		                if(this.value){
		                    let num=parseFloat(this.value.replace(/,/g,'')); 
		                    if(!isNaN(num)){
		                        this.value=num%1===0?num.toLocaleString('en-US'):
		                        num.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
		                    }
		                }
		                \" $disabled", 
		            $existinggrossprofit
		        ) . "
		        
		        	<input style='display:none'
				        name='{$prefixType}_grossprofit_{$ki}'
				        id='{$prefixType}_grossprofit_{$ki}'
				        value='" . str_replace(',', '', $existinggrossprofit) . "' />
		            
		        </td></tr>";
		        
				
		        $str .= "<tr>
		        <td colspan = '4'></td>
		        <td style='padding:3px;width:25%;text-align:left'>Levy</td>
		        <td colspan = '3' id='{$prefixType}_levy_gross_{$ki}' style='padding:3px;text-align:right;font-size:12px'>
		                    " . number_format($existingLevy, 2) . "
		                </td></tr>";
			
				
			}
			
		}

    }
    
$str .= "
<tr style='color:#000;'>

    <td></td>
    <td></td>

    <td style='width:25%;padding:6px;text-align:left;font-size:13px'>
        Unclaimed
    </td>

    <td colspan='3'>
        <input type='text'
            name='new_unclaimed_{$ki}_display'
            id='new_unclaimed_{$ki}_dispaly'
            class='txt sum-winning'
            value='".$data1['unclaimedggr']."'
            style='$inputStyle1 width:100px;
                   min-width:100px;
                   max-width:100px;
                   text-align:right'
            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
                     calculateUnclaimedLevy(this);
                     recalcTotals(this);\"
            onblur=\"if(this.value){
                this.value=parseFloat(this.value.replace(/,/g,''))
                .toLocaleString('en-US',{
                    minimumFractionDigits:2,
                    maximumFractionDigits:2
                });
            }
            document.getElementById('new_unclaimed_{$ki}').value=this.value.replace(/,/g,'');\"
            $fieldreadonly
        />
        
	    <input style='display:none'
	        name='new_unclaimed_{$ki}'
	        id='new_unclaimed_{$ki}'
	        value='" . str_replace(',', '', $data1['unclaimedggr']) . "' />
    </td>

    <td  style='width:25%;padding:6px;text-align:left;font-size:13px'>
        Levy
    </td>

    <td colspan='3'>
        <input type='text'
            name='new_unclaimed_levy_{$ki}_display'
            id='new_unclaimed_levy_{$ki}_display'
            class='txt'
            value='".$data1['unclaimedlevy']."'
            style='width:100px;
                   min-width:100px;
                   max-width:100px;
                   border:transparent;
                   text-align:right'
            readonly
            $disabled
        />
        
		 <input style='display:none'
		        name='new_unclaimed_levy_{$ki}'
		        id='new_unclaimed_levy_{$ki}'
		        value='" . str_replace(',', '', $data1['unclaimedlevy']) . "' />
        
    </td>

</tr>";
    
    }
}

    

	
	$str .= "<br><tr style='font-weight:bold;'>
				<td colspan='6'></td>
	            <td style='padding:5px;text-align:left;'><b>TOTAL</b></td>
	    		<td id='total_levy' style='text-align:left;padding:3px;text-align:right'>" . number_format($data1['total_levypayable'] ?? $totallevy, 2) . "</td>
	            
	        </tr>
	    </table>
		<br>
		<div style='font-size:13px;font-style:italic;margin-left:17px'>
		    <b>HR</b> – Horse Racing&nbsp;&nbsp;&nbsp;&nbsp;
		    <b>SB</b> – <i>Sports Betting (incl numbers)</i>&nbsp;&nbsp;&nbsp;&nbsp;
		    <b>adjustments</b> – Excess of Liability
		</div><br>";
    
	$str .= "
		
		<br>
		<div id='errorMsg' style='width:900px;margin:0 auto;font-size:14px;color:red;text-align:left;display:none;'></div>
		<div style='width:900px;margin:0 auto;font-size:14px;line-height:1.6;'>
		    <label style='display:flex;align-items:flex-start;gap:8px;cursor:pointer;'>
		        <input type='hidden' name='declaration' id='declaration' value='".$checkedAttr."' />
				<input type='checkbox'
				    name='declaration_display'
				    id='declaration_display'
				    value='1'
				    style='margin-top:4px;'
				    $checkedAttr $disabled
				    onchange=\"document.getElementById('declaration').value = this.checked ? 1 : 0;\"
				/>
		        <span>I declare that the particulars in this return are true and correct and agree to the approved systems and approvals in place by MER.</span>
		    </label>
		</div>
		
		<br>
		
		<table border=0 style='width:900px;margin:0 auto;font-size:14px;'>
		    <tr>
		        <td style='padding:5px;'>
			        <b>NAME:</b><br>
			
			        <input type='text' name='sign_name_display' id='sign_name_display' value='".$value."' class='txt' style='border:1px solid #000;' readonly $disabled
			            oninput=\"document.getElementById('sign_name').value=this.value;\"
			        />
			
			        <input type='hidden' name='sign_name' id='sign_name' value='".$value."' />
		        </td>
		    </tr>
		    <tr>
		    <td style='padding:5px;'>
		        <b>CAPACITY:</b><br>
			        <input type='text'
			            name='sign_capacity_display'
			            id='sign_capacity_display'
			            value='".($data1['capacity'] ?? "")."'
			            class='txt'
			            style='border:1px solid #000;'
			            $disabled
			            oninput=\"document.getElementById('sign_capacity').value=this.value;\"
			        />
			
			        <input type='hidden'
			            name='sign_capacity'
			            id='sign_capacity'
			            value='".($data1['capacity'] ?? "")."'
			        />
		        </td>
		    </tr>
		    <tr>
		        <td colspan=3 style='padding:5px;'>
			        <b>DATE:</b><br>
			
			        <input type='date'
			            name='sign_date_display'
			            id='sign_date_display'
			            value='".(isset($data1['date']) 
			                ? date('Y-m-d', strtotime($data1['date'])) 
			                : date('Y-m-d'))."'
			            class='txt'
			            style='border:1px solid #000;'
			            $disabled
			            onchange=\"document.getElementById('sign_date').value=this.value;\"
			        />
			
			        <input type='hidden'
			            name='sign_date'
			            id='sign_date'
			            value='".(isset($data1['date']) 
			                ? date('Y-m-d', strtotime($data1['date'])) 
			                : date('Y-m-d'))."'
			        />
		        </td>
		    </tr>
		</table>
		
		<br>
		
		<div style='text-align:center;'>";
		if ($fieldreadonly != 'disabled') {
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
		
		    let originalstake = parseFloat(
		        (document.getElementById(prefixType + '_originalstake_' + ki +'_display')?.value || '0')
		        .replace(/,/g, '')
		    ) || 0;
		
		    let win = parseFloat(
		        (document.getElementById(prefixType + '_win_' + ki +'_display')?.value || '0')
		        .replace(/,/g, '')
		    ) || 0;
		
		    let winning = parseFloat(
		        (document.getElementById(prefixType + '_winning_' + ki +'_display')?.value || '0')
		        .replace(/,/g, '')
		    ) || 0;
		
		    let ggr = 0;
		
		    let ggrEl = document.getElementById(prefixType + '_ggr_' + ki +'_display');
		    if (!ggrEl) return;
		
		    // HR → Winning Stake - winning
		    if (ggrEl.dataset.type === 'HR') {
		        ggr = winning - win;
		    }
		
		    // Set value ONLY (rest handled by existing oninput)
		    ggrEl.value = ggr.toFixed(2);
		
		    // Trigger existing oninput logic of GGR field
		    ggrEl.dispatchEvent(new Event('input'));
		}
		function calcGrossProfit(prefixType, ki) {
		
		    let amountwagered = parseFloat(
		        (document.getElementById(prefixType + '_amountwagered_' + ki +'_display')?.value || '0')
		        .replace(/,/g, '')
		    ) || 0;
		
		    let winningbetpaid = parseFloat(
		        (document.getElementById(prefixType + '_winningbetpaid_' + ki +'_display')?.value || '0')
		        .replace(/,/g, '')
		    ) || 0;
		
		    let agrossprofit = 0;
		
		    let agrossprofitEl = document.getElementById(prefixType + '_grossprofit_' + ki +'_display');
		    if (!agrossprofitEl) return;
		
		    if (agrossprofitEl) {
		        agrossprofit = amountwagered - winningbetpaid;
		    }
		
		    // Set value ONLY (rest handled by existing oninput)
		    agrossprofitEl.value = agrossprofit.toFixed(2);
		
		    // Trigger existing oninput logic of GGR field
		    agrossprofitEl.dispatchEvent(new Event('input'));
		}
		
function recalcTotals(el) {

    let totaloriginalstake = 0,
        totalWin = 0,
        totalwinning = 0,
        totaladjustments = 0,
        totalGgr = 0,
        totalLevy = 0;

    // Levy %
    const levyPercentHorseRacing = parseFloat(".$levyPercentHorseRacing.") || 0;
    const levyPercentSport       = parseFloat(".$levyPercentSport.") || 0;
    const levyPercentunclaimed   = parseFloat(".$levyPercentunclaimed.") || 0;

    // Helper
    const val = n => parseFloat(String(n).replace(/,/g, '').trim()) || 0;

    // Original Stake
    document.querySelectorAll('.sum-originalstake').forEach(i => {
        totaloriginalstake += val(i.value);
    });

    // Winning Stake
    document.querySelectorAll('.sum-win').forEach(i => {
        totalWin += val(i.value);
    });

    // Winnings
    document.querySelectorAll('.sum-winning').forEach(i => {
        totalwinning += val(i.value);
    });

    // Adjustments
    document.querySelectorAll('.sum-adjustments').forEach(i => {
        totaladjustments += val(i.value);
    });


    document.querySelectorAll('.sum-ggr').forEach(input => {

        let ggrVal = val(input.value);

        totalGgr += ggrVal;

        let levyPercent = input.id.includes('_hr_')
            ? levyPercentHorseRacing
            : levyPercentSport;

        let levyAmount = ggrVal * (levyPercent / 100);

        // Levy field id
        let levyEl = document.getElementById(
            input.id.replace('_ggr_', '_levy_ggr_')
        );

        if (levyEl) {
            levyEl.innerText = levyAmount.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        totalLevy += levyAmount;
    });


    document.querySelectorAll('.sum-grossprofit').forEach(input => {

        let grossVal = val(input.value);

        let levyPercent = input.id.includes('_hr_')
            ? levyPercentHorseRacing
            : levyPercentSport;

        let levyAmount = grossVal * (levyPercent / 100);

        // Levy field id
        let levyEl = document.getElementById(
            input.id.replace('_grossprofit_', '_levy_gross_')
        );

        if (levyEl) {
            levyEl.innerText = levyAmount.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        totalLevy += levyAmount;
    });


     let idx = el.id.match(/\d+/)[0];

    let unclaimedInput =
        document.getElementById('new_unclaimed_' + idx + '_dispaly');
console.log(unclaimedInput);
    let unclaimed = unclaimedInput
        ? val(unclaimedInput.value)
        : 0;
    console.log(unclaimed);

    let unclaimedLevy =
        unclaimed * (levyPercentunclaimed / 100);

    // Display field
    let unclaimedLevyField =
        document.getElementById('new_unclaimed_levy_' + idx + '_display');

    if (unclaimedLevyField) {
        unclaimedLevyField.value =
            unclaimedLevy.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
    }

    // Hidden field
    let unclaimedLevyField1 =
        document.getElementById('new_unclaimed_levy_' + idx);

    if (unclaimedLevyField1) {
        unclaimedLevyField1.value =
            unclaimedLevy.toFixed(2);
    }

    totalLevy += unclaimedLevy;


    let total_originalstake =
        document.getElementById('total_originalstake');

    if (total_originalstake) {
        total_originalstake.innerText =
            totaloriginalstake.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
    }


    let total_win =
        document.getElementById('total_win');

    if (total_win) {
        total_win.innerText =
            totalWin.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
    }


    let total_winning =
        document.getElementById('total_winning');

    if (total_winning) {
        total_winning.innerText =
            totalwinning.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
    }


    let total_adjustments =
        document.getElementById('total_adjustments');

    if (total_adjustments) {
        total_adjustments.innerText =
            totaladjustments.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
    }


    let total_ggr =
        document.getElementById('total_ggr');

    if (total_ggr) {
        total_ggr.innerText =
            totalGgr.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
    }


    let total_levy =
        document.getElementById('total_levy');

    if (total_levy) {
        total_levy.innerText =
            totalLevy.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
    }
}



	function validateForm() {
		var name = document.getElementsByName('sign_name')[0].value.trim();
        var capacity = document.getElementsByName('sign_capacity')[0].value.trim();
        var date = document.getElementsByName('sign_date')[0].value.trim();
        var checkbox = document.getElementsByName('declaration_display')[0].checked;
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
    
 //   function validateNotEmpty(input, fieldName) {
	//     const errorDiv = document.getElementById('errorDiv');
	//     if (input.value.trim() === '') {
	//         errorDiv.textContent = fieldName + ' field cannot be empty!';
	//         input.style.borderColor = 'red';
	//     } else {
	//         errorDiv.textContent = '';
	//         input.style.borderColor = 'gray';
	//     }
	// }
	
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