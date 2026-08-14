<?php
// remittances_declarations.php
	$dovar="plumbee";
	if ($dovar != "plumbee") dovarError();
	$_POSTDATA=$_POST;
	fw_output("<script type='text/javascript'>openPopup(300,100,1100,600)</script>\n", "script");
	fw_output(popupBand("Levy Declaration")); 

    $sql = "selrec licensenumber, industry, monthyear, recordstatus, wageringsystem, tradingname, businessname, custrefno, uploadtype
    		FROM _pb_remittancehead
            WHERE recordtype='Remittances Upload' AND id='".$_REQDATA['hid']."'";
    $data = getValueForPS($sql);

    if($data['industry'] == 'Tote'){
		formpagetotalisator($_REQDATA, $_POSTDATA, $data);
	}else {
    	$str .= "<div style='padding:10px; margin:20px 20px; border:1px solid #b28f59; background:#fff; color:#333; font-size:14px; border-radius:5px;'>
            This is " . htmlspecialchars($industry) . "
          </div>";
    	fw_output($str);
	}


function formpagetotalisator($_REQDATA, $_POSTDATA, $data = array()) {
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
        // $disabled = ( in_array(strtolower($recordstatus), ["open"]) && ($_SESSION['user_entitytype'] === "Sole Proprietor" || $_SESSION['user_entitytype'] === "Company Manager" || $_SESSION['user_entitytype'] === "Consultant") ) ? "" : "disabled";


    // Convert YYYYMM → Month YYYY
    $month_display = preg_match("/^(\d{4})(\d{2})$/", $monthyear, $m) ? date("F Y", strtotime($m[1]."-".$m[2]."-01")) : $monthyear;

    // Fetch details
    $sqlrows = "selrec lookname, looktype, txt1
        FROM _pb_lookups
        WHERE recordtype = 'Gambling declaration details'
          AND status = 'Active'
          AND looktype = 'Tote'
        ORDER BY slno ASC";
    $res = PW_sql2rsPS($sqlrows);    
    $details = [];
    while ($row = PW_fetchArray($res)) {
        $details[] = [
            'name'  => $row['lookname'],
            'count' => !empty($row['txt1']) ? (int)$row['txt1'] : 1
        ];
    }
    
    $wageringsystem_rs = PW_sql2rsPS("
	    selrec txt1 
	    from _pb_mer_installedsystems 
	    where systemtype='Wagering System' and Category='Totalisator' and status='Active'
	    and licencenumber='".$licensee."'
	");
	
	$wageringsystem_arr = [];
	
	if (!empty($wageringsystem_rs)) {
	    foreach ($wageringsystem_rs as $row) {
	        $wageringsystem_arr[] = $row['txt1'];
	    }
	}

    $levyspercentage1 = "selrec txt1 from _pb_lookups where status='Active' and looktype='Gambling Industry' and lookname='Tote'";
    $levyPercenttote       = getValueForPS($levyspercentage1);
    $levyRate = floatval($levyPercenttote) / 100;
    // printr($levyPercenttote);
    
    $levyspercentageunclaimed = "selrec unclaimed from _pb_lookups where status='Active' and looktype='Gambling Industry' and lookname='Tote'";
    $levyPercentunclaimed       = getValueForPS($levyspercentageunclaimed);

    $licensee_val       = $_POSTDATA['licensee'] ?? $licensee;
    $wageringsystem_val = str_replace("~", ", ", $_POSTDATA['wageringsystem'] ?? $wageringsystem);
    $month_val          = $_POSTDATA['month'] ?? $month_display;
    $tradingname_val    = $_POSTDATA['tradingname'] ?? $tradingname;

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
   
    if ($hdr = PW_fetchArray($existingheaderdata)) {
	    $existingId = $hdr['id'];
	}

	    $query = "selrec * FROM _pb_gambling_declarartions
	              WHERE license_no = '$licensee_val'
	                AND industry   = '$industry'
	                AND month      = '$month_val'
	                AND status     = 'Active'
	                AND linkedid   = '".$_REQUEST['hid']."'";
	    $existingheaderdata = PW_sql2rsPS($query);
	    $data1 = getValueForPS($query);
	   
    if ($hdr = PW_fetchArray($existingheaderdata)) {
	    $existingId = $hdr['id'];
	}
	
	
	if ($existingId) {
	
	    $exstinglinesdata = PW_sql2rsPS("
	        selrec * FROM _pb_gambling_declarartions_lines
	        WHERE linkedto = '_pb_remittancehead'
	          AND status   = 'Active'
	          AND linkedid = '".$_REQUEST['hid']."'
	        ORDER BY slno
	    "); 
	
		while ($row = PW_fetchArray($exstinglinesdata)) {
		
		    $groupName = $row['licenseepremesis'] ?? '';
		    $details   = $row['details'] ?? '';
		    $type      = $row['txt1'] ?? '';
		    $ws        = $row['wageringsystem'] ?? 'UNKNOWN';
		
		    $existingLines[$ws][$groupName][$type][$details] = $row;
		}
	}
	
	$wsData = $existingLines;
		// printr($wsData);
	if (isset($_POSTDATA['psubmit'])) {

	    $total_ops  = 0;
	    $total_cems = 0;
	    $total_levy = 0;

	    foreach ($existingLines as $line) {
	        $ops  = floatval(str_replace(',', '', $line['ops_2'] ?? 0));
	        $cems = floatval(str_replace(',', '', $line['grossgambling2'] ?? 0));
	        $levy = floatval(str_replace(',', '', $line['levypayable'] ?? 0));
	
	        $total_ops  += $ops;
	        $total_cems += $cems;
	        $total_levy += $levy;
	    }

		$total_pay += floatval(str_replace(',', '', $_POSTDATA['new_unclaimed_0'] ?? 0));
		$total_levy   += floatval(str_replace(',', '', $_POSTDATA['new_unclaimed_levy_0'] ?? 0));
		
		$l = 0;
		if (!$existingId) {
		   
		   $total_ops = $total_win = $total_pay = $total_levy = 0;
			$slno = 1;
			$types = ['HR', 'SB', 'Other'];
			$modes = ['Retail', 'Online'];
			
			// Step 1: Detect all premises group indexes dynamically
			$premisesGroups = [];
			foreach ($_POSTDATA as $key => $val) {
			    if (preg_match("/_name_hidden_(\d+)_0$/", $key, $m)) {
			        $premisesGroups[] = (int)$m[1];
			    }
			}
			sort($premisesGroups);
			// Step 2: Loop through each detected premises group
			foreach ($premisesGroups as $gIndex => $groupIndex) {
	
			    $kiStart = ($gIndex * 6) + 1;
			    // Extract licensee premises name (like kphb)
				$licenseePremises = '';
				$baseKeyPrefix = '';
				
				foreach ($_POSTDATA as $key => $val) {
				    if (preg_match("/^(.*)_name_hidden_{$groupIndex}_0$/", $key, $m)) {
				        $baseKeyPrefix = $m[1];   // dynamic prefix (kphb, madhapur...)
				        $licenseePremises = trim($val);
				        break;
				    }
				}
				
				if (empty($licenseePremises)) continue;
			
			    // Loop through 6 rows of this premises
			    for ($rowOffset = 0; $rowOffset < 6; $rowOffset++) {
			        $ki = $kiStart + $rowOffset;
			        foreach ($types as $type) {
			            foreach ($modes as $mode) {
			                $suffix = strtolower($type);
			                $modeLower = strtolower($mode);
			
			                // Build key like: licenseename_hr_online_2_turnover
			                $prefixFull = "{$baseKeyPrefix}_{$type}_{$modeLower}_{$ki}";
			                $ops_key  = "{$prefixFull}_turnover";
			                $win_key  = "{$prefixFull}_takeout";
			                $pay_key  = "{$prefixFull}_dividends";
			                $levy_key = "{$prefixFull}_levy_val";
			                $wsName = $_POSTDATA["ws_name_{$ki}"] ?? '';

			                $ops  = floatval(str_replace(',', '', $_POSTDATA[$ops_key] ?? 0));
			                $win  = floatval(str_replace(',', '', $_POSTDATA[$win_key] ?? 0));
			                $pay  = floatval(str_replace(',', '', $_POSTDATA[$pay_key] ?? 0));
			                $levy = floatval(str_replace(',', '', $_POSTDATA[$levy_key] ?? 0));

			                // Skip empty rows
			                if ($ops == 0 && $win == 0 && $pay == 0 && $levy == 0) continue;
			
			                // Update totals
			                $total_ops  += $ops;
			                $total_win  += $win;
			                $total_pay  += $pay;
			                $total_levy += $levy;

			                // Prepare data for insertion
			                $dsLine = [
			                    'details'          => $mode,
			                    'txt1'             => $type,
			                    'grossgambling1'   => $ops,
			                    'takeout'          => $win,
			                    'grossgambling2'   => $pay,
			                    'levypayable'      => $levy,
			                    'slno'             => $slno,
			                    'licenseepremesis' => $licenseePremises,
			                    'wageringsystem'   => $wsName,
			                    'recordtype'       => "Remittances Declarations Lines",
			                    'linkedid'         => $_REQUEST['hid'] ?? null,
			                    'linkedto'         => "_pb_remittancehead",
			                    'status'           => 'Active',
			                ];
			                
			                if (!empty($_REQUEST['hid'])) {
			                    $dsRemit = [
			                        'id' => $_REQUEST['hid'],
			                        'levies_amount' => $total_levy,
			                        'declaration_status' => "Submitted"
			                    ];
			                    updateRecord($dsRemit, "_pb_remittancehead");
			                }
			                insertRecord($dsLine, "_pb_gambling_declarartions_lines");
			                
			                $lastinsertedid = $_SESSION['lastinsertedid'] ?? null;
			                if ($lastinsertedid) {
			                    $dsHeader = [
			                        'id' => $lastinsertedid,
			                        'total_grossgambling_cash' => $total_ops,
			                        'total_levypayable' => $total_levy,
			                        'winningstake' => $total_win,
			                        'payout_total' => $total_pay,
			                        'total_grossgambling_cems' => $total_ops
			                    ];
			                    updateRecord($dsHeader, "_pb_gambling_declarartions");
			                }
			                $l++;
			                $slno++;
			            }
			        }
			    }
			}
	}
			$total_pay += floatval(str_replace(',', '', $_POSTDATA['new_unclaimed_0'] ?? 0));
			$total_levy   += floatval(str_replace(',', '', $_POSTDATA['new_unclaimed_levy_0'] ?? 0));
			
			if($_POSTDATA['ws_in_use']=='' or is_null($_POSTDATA['ws_in_use'])) $_POSTDATA['ws_in_use']="NA";
			if($_POSTDATA['ws_not_in_use']=='' or is_null($_POSTDATA['ws_not_in_use'])) $_POSTDATA['ws_not_in_use']="NA";
			
			$unclaimedggr = floatval(str_replace(',', '', $_POSTDATA['new_unclaimed_0'] ?? 0));
			$unclaimedlevy = floatval(str_replace(',', '', $_POSTDATA['new_unclaimed_levy_0'] ?? 0));
			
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
		        'ws_in_use'          => $_POSTDATA['ws_in_use'] ?? '',
			    'ws_not_in_use'      => $_POSTDATA['ws_not_in_use'] ?? '',
			    'online_betting_url' => $_POSTDATA['online_betting_url'] ?? '',
			    'telephone_betting'  => $_POSTDATA['telephone_betting'] ?? '',
			    'unclaimed_payouts'  => $_POSTDATA['unclaimed_payouts'] ?? '',
			    'games_approved'     => $_POSTDATA['games_approved'] ?? '',
			    'games_not_in_use'   => $_POSTDATA['games_not_in_use'] ?? '',
			    'terminals_linked'   => $_POSTDATA['terminals_linked'] ?? '',
			    'outlets_operational' => $_POSTDATA['outlets_operational'] ?? '',
			    'outlets_not_operational'=> $_POSTDATA['outlets_not_operational'] ?? '',
			    'total_grossgambling_cash' => $total_ops,
		        'total_grossgambling_cems' => $total_ops,
		        'total_levypayable' => $total_levy,
		        'winningstake' => $total_win,
			    'payout_total' => $total_pay,
			    'unclaimedggr' => $unclaimedggr,
        		'unclaimedlevy'=> $unclaimedlevy,
		        
		        'status'     => 'Active',
		        'linkedid'   => $_REQUEST['hid'] ?? '',
		        'linkedto'   => "_pb_remittancehead",
		        'custrefno'  => $custrefno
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
		    }
			
		   		if($l > 0){
			    	 $_SESSION['postbackMsg']= "Declaration Submited Successfully";
				    fw_output("\n<script>o=parent.frames['listf'];o.location.reload();</script>\n","script");
			    } 
			// }
		
if ($existingId) {

    $total_ops = $total_win = $total_pay = $total_levy = 0;
    $slno = 1;
    $types = ['HR', 'SB', 'Other'];
    $modes = ['Retail', 'Online'];

    $processedKeys = [];

    $premisesGroups = [];
    foreach ($_POSTDATA as $key => $val) {
        if (preg_match("/_name_hidden_(\d+)_0$/", $key, $m)) {
            $groupIndex = $m[1];
            $prefix = substr($key, 0, strpos($key, "_name_hidden_"));
            $premisesGroups[$groupIndex] = $prefix;
        }
    }
    ksort($premisesGroups);

    foreach ($premisesGroups as $groupIndex => $keyPrefix) {

        $licenseePremises = trim($_POSTDATA["{$keyPrefix}_name_hidden_{$groupIndex}_0"] ?? '');
        if (empty($licenseePremises)) continue;

        $availableIndexes = [];
        foreach ($_POSTDATA as $k => $v) {
            if (preg_match("/^{$keyPrefix}_(HR|SB|Other)_(retail|online)_(\d+)_id$/i", $k, $m)) {
                $availableIndexes[] = (int)$m[3];
            }
        }
        sort($availableIndexes);

        foreach ($availableIndexes as $ki) {
            foreach ($types as $type) {
                foreach ($modes as $mode) {

                    $modeLower = strtolower($mode);
                    $prefixFull = "{$keyPrefix}_{$type}_{$modeLower}_{$ki}";
                    $wsName = $_POSTDATA["ws_name_{$ki}"] ?? '';
                    $row_id_key = "{$prefixFull}_id";
                    $existingIdForRow = $_POSTDATA[$row_id_key] ?? '';

                    // Values
                    $ops  = isset($_POSTDATA["{$prefixFull}_turnover"])
                        ? (float) str_replace(',', '', $_POSTDATA["{$prefixFull}_turnover"])
                        : 0.0;

                    $win  = isset($_POSTDATA["{$prefixFull}_takeout"])
                        ? (float) str_replace(',', '', $_POSTDATA["{$prefixFull}_takeout"])
                        : 0.0;

                    $pay  = isset($_POSTDATA["{$prefixFull}_dividends"])
                        ? (float) str_replace(',', '', $_POSTDATA["{$prefixFull}_dividends"])
                        : 0.0;

                    $levy = isset($_POSTDATA["{$prefixFull}_levy_val"])
                        ? (float) str_replace(',', '', $_POSTDATA["{$prefixFull}_levy_val"])
                        : 0.0;

                    if (
                        empty($existingIdForRow) &&
                        $ops == 0 && $win == 0 && $pay == 0 && $levy == 0
                    ) {
                        continue;
                    }

                    $uniqueKey = $prefixFull;

                    if (!isset($processedKeys[$uniqueKey])) {
                        $total_ops  += $ops;
                        $total_win  += $win;
                        $total_pay  += $pay;
                        $total_levy += $levy;

                        $processedKeys[$uniqueKey] = true;
                    }

                    $updateData = [
                        'details'          => $mode,
                        'txt1'             => $type,
                        'grossgambling1'   => $ops,
                        'takeout'          => $win,
                        'grossgambling2'   => $pay,
                        'levypayable'      => $levy,
                        'licenseepremesis' => $licenseePremises,
                        'wageringsystem'   => $wsName,
                        'linkedid'         => $_REQUEST['hid'],
                        'linkedto'         => "_pb_remittancehead",
                        'slno'             => $slno,
                        'status'           => 'Active'
                    ];

                    // Update or insert
                    if (!empty($existingIdForRow)) {
                        $updateData['id'] = $existingIdForRow;
                        updateRecord($updateData, "_pb_gambling_declarartions_lines");
                    } else {
                        insertRecord($updateData, "_pb_gambling_declarartions_lines");
                        $l++;
                    }

                    $slno++;
                }
            }
        }
    }

    $total_pay += floatval(str_replace(',', '', $_POSTDATA['new_unclaimed_0'] ?? 0));
    $total_levy += floatval(str_replace(',', '', $_POSTDATA['new_unclaimed_levy_0'] ?? 0));

    $dsRemit = [
        'id' => $_REQUEST['hid'],
        'levies_amount' => $total_levy,
        'declaration_status' => "Submitted"
    ];
    updateRecord($dsRemit, "_pb_remittancehead");

    $dsHeader = [
        'id' => $existingId,
        'total_grossgambling_cash' => $total_ops,
        'total_levypayable' => $total_levy,
        'winningstake' => $total_win,
        'payout_total' => $total_pay,
        'total_grossgambling_cems' => $total_ops
    ];
    updateRecord($dsHeader, "_pb_gambling_declarartions");
}
	
	
	    $query = "selrec * FROM _pb_gambling_declarartions
	              WHERE license_no = '$licensee_val'
	                AND industry   = '$industry'
	                AND month      = '$month_val'
	                AND status     = 'Active'
	                AND linkedid   = '".$_REQUEST['hid']."'";
	    $existingheaderdata = PW_sql2rsPS($query);
	    $data1 = getValueForPS($query);
	   
    if ($hdr = PW_fetchArray($existingheaderdata)) {
	    $existingId = $hdr['id'];
	}
	
	$existingLines = [];
	
	if ($existingId) {
	
	    $exstinglinesdata = PW_sql2rsPS("
	        selrec * FROM _pb_gambling_declarartions_lines
	        WHERE linkedto = '_pb_remittancehead'
	          AND status   = 'Active'
	          AND linkedid = '".$_REQUEST['hid']."'
	        ORDER BY slno
	    "); 
	
		while ($row = PW_fetchArray($exstinglinesdata)) {
		
		    $groupName = $row['licenseepremesis'] ?? '';
		    $details   = $row['details'] ?? '';
		    $type      = $row['txt1'] ?? '';
		    $ws        = $row['wageringsystem'] ?? 'UNKNOWN';
		
		    $existingLines[$ws][$groupName][$type][$details] = $row;
		}
	}

	$wsData = $existingLines;
	
	        $msg = "<div style='text-align:left;color:green;font-weight:bold;margin-left:15px;font-size:20px'>
	              Declaration ".($existingId ? "Updated" : "Submitted")." Successfully!
	            </div>";
	}
	
	// printr($wsData);
    // Checkbox handling
    $checkbox = $data1['checkbox'] ?? 0;
    $checkedAttr = ($checkbox == 1) ? "checked" : "";

    $imgeattachdata = getValueForPS("selrec att.encfilename from _pb_attachments att inner join _pb_setup setup on setup.id = att.linkedid and setup.status='Active' where att.subject='Declarations logo' ");
   
    // Start HTML
    $str = "<div id='printtable' class='container'>".formTagOpen("f1 onsubmit=\"return onFormSubmit();\"")."
    <h3 align='center' style='margin-top:50px;'><b>TOTALISATOR MONTHLY DECLARATION</b></h3><br>".$msg;
     $msg;
     
    $str .= " <table border='0' style='border-collapse:collapse;font-size:14px;margin-left:10px; width:100%;'>
    		<tr>
        		<div id='error_message' style='color:red;font-size:14px;margin-bottom:10px;margin-left:28px'></div>
		        <td rowspan='3' style='padding:0; width:70%; vertical-align:top;'>
        	    <table border='0' style='border-collapse:separate; border-spacing:8px; width:100%;'>
                
	                <tr>
	                    <td style='padding:0; width:30%;'><b>LICENCE NUMBER:</b></td>
	                    <td style='padding:5px; border:1px solid #000; width:70%;'>$licensee_val</td>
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
            		<img style='margin-left:65%; max-width:80%; height:150px;' src='".APPFULLPATH."do.php?".pw_enc("pw=Fw_imageview.php&rq1=".$imgeattachdata)."'>
        		</td>
			</tr>
			</table><br>";
    
    
	$str .= "
			<table id='declarationTable' border='1' 
			    style='border-collapse:collapse;border-color:#000;width:970px;margin:0 auto;
			           font-size:14px;text-align:center;'>
			    <tr style='background:#002060;color:#fff;'>
			        <th style='padding:6px;text-align:center'>Licensee Premises</th>
			        <th style='padding:6px;text-align:center';width:150px;>Wagering System</th> 
			        <th style='padding:6px;text-align:center'>Type</th>
			        <th style='padding:6px;text-align:center'>Mode</th>
			        <th style='padding:6px;text-align:center'>Turnover</th>
			        <th style='padding:6px;text-align:center'>Take Out</th>	
			        <th style='padding:6px;text-align:center'>Dividends</th>
			        <th style='padding:6px;text-align:center'>Levy Payable</th>
			    </tr>";
	$uniqueExistingPremises = [];
	foreach ($existingLines as $premises => $types) {

	    foreach ($types as $type => $modes) {
	    	
	        foreach ($modes as $mode => $record) {
	            if (!isset($uniqueExistingPremises[$premises])) {
	                $uniqueExistingPremises[$premises] = [
	                    'name' => $premises,
	                    'count' => 1
	                ];
	            }
	        }
	    }
	}

	$premisesData = $uniqueExistingPremises;
	
	$minimumGroups = 1;
	$existingCount = count($premisesData);
	
	if ($existingCount < $minimumGroups) {
	
	    $placeholderNamePrefix = 'STATIC_ENTRY_';
	
	    for ($i = 1; $i <= ($minimumGroups - $existingCount); $i++) {
	
	        $key = $placeholderNamePrefix . $i;
	
	        $premisesData[$key] = [
	            'name' => 'Licensee Name',
	            'count' => 1,
	            'is_static' => true
	        ];
	    }
	}

	$ki = 1;
	$groupIndex = 2; 
	$groupIncrement = 6;
$uniqueWS = $wageringsystem_arr;

$uniqueWS = array_map('trim', $uniqueWS);

$normalizedWsData = [];
foreach ($wsData as $wsName => $data) {
    $normalizedWsData[trim($wsName)] = $data;
}
$wsData = $normalizedWsData;

$wsCounts = array_count_values($uniqueWS);

    if (empty($wsData)) {
	    foreach ($uniqueWS as $wsName) {
	        $wsData[$wsName] = [
	            'STATIC_ENTRY_1' => [
	                'is_static' => true
	            ]
	        ];
	    }
	}
	
foreach ($uniqueWS as $wsName) {
	
	$systemPrinted = false;

    $groups = $wsData[$wsName] ?? [];

    $wsRowSpan = $wsCounts[$wsName] * count($groups) * 6;
    $isFirstWSRow = true;
    for ($dup = 0; $dup < $wsCounts[$wsName]; $dup++) {
        // printr($groups);
        foreach ($groups as $name => $typesData) {
        // printr($name);
        $row = [
            'name' => $name,
            'is_static' => $typesData['is_static'] ?? false
        ];
		
	    $displayName = $row['name']; 
	    $isStaticPlaceholder = $row['is_static'] ?? false;
	    $keyPrefix = strtolower(str_replace(' ', '', $displayName));
	    $groupId = "group_" . strtolower(str_replace(' ', '', $name));
	    $isFirstRow = true;
	
	    foreach (['HR', 'SB', 'Other'] as $type) {
	        $isFirstTypeRow = true;
	
	        foreach (['Retail', 'Online'] as $mode) {
	            $modeLower = strtolower($mode);
	            $prefixFull = "{$keyPrefix}_{$type}_{$modeLower}_{$ki}";
	            
	            if (!$isStaticPlaceholder) {
	                $existingData = $wsData[$wsName][$name][$type][$mode] ?? [];
	                $existingOps  = $existingData['grossgambling1'] ?? '';
	                $existingWin  = $existingData['takeout'] ?? '';
	                $existingPay  = $existingData['grossgambling2'] ?? '';
	                $existingLevy = $existingData['levypayable'] ?? 0;
	                $existingid   = $existingData['id'] ?? '';
	            } else {
	                $existingOps = $existingWin = $existingPay = $existingid = '';
	                $existingLevy = 0;
	            }
	
	            $str .= "<tr data-group='{$groupId}'>";
	            

	
	            if ($isFirstRow) {
	                $rowsPerPremisesGroup = 6;
	                $mainPremisesInputName = "{$keyPrefix}_visible_name_{$groupIndex}";
	                $repeatClass = "autoFill_{$groupIndex}";
	                $displayValue = $isStaticPlaceholder ? '' : htmlspecialchars($displayName);
	
	                $str .= "<td rowspan='{$rowsPerPremisesGroup}' style='padding:5px;text-align:left;vertical-align:center;'>";
	                $licenseePremisesDisplayName = null;
	                if($displayValue){
	                	$licenseePremisesDisplayName = $displayValue;
	                } else {
	                		$licenseePremisesDisplayName = $tradingname_val;
	                }
	                

	                $str .= "<input type='text' 
	                                name='{$mainPremisesInputName}' 
	                                class='txt firstPremises {$repeatClass}' 
	                                style='$inputStyle width:150px; min-width:150px; max-width:150px;border:1px solid #ccc;padding:3px;' 
	                                value='{$licenseePremisesDisplayName}' $disabled/>";
	                $str .= "</td>";
	
	                for ($j = 0; $j < $rowsPerPremisesGroup; $j++) {
	                    $str .= "<input type='hidden' 
	                                    name='{$keyPrefix}_name_hidden_{$groupIndex}_{$j}' 
	                                    class='{$repeatClass}' 
	                                    value='{$licenseePremisesDisplayName}' />";
	                }
	
	                $isFirstRow = false;
	            }
	            
				if (!$systemPrinted) {
				    $str .= "<td rowspan='6'>{$wsName}</td>";
				    $systemPrinted = true;
				}

					
				$str .= "<input type='hidden' 
					    name='ws_name_{$ki}' 
					    value='".htmlspecialchars($wsName)."' />";
	            
				$str .= "<td style='display:none;'>
	                <input type='hidden' name='{$prefixFull}_id' id='{$prefixFull}_id' value='{$existingid}' $disabled>
	            </td>";
	
	            if ($isFirstTypeRow) {
	                $str .= "<td rowspan='2' style='padding:5px;text-align:left;vertical-align:top;'>{$type}</td>";
	                $isFirstTypeRow = false; 
	            }
	
	            $str .= "<td style='padding:5px;text-align:left;'>{$mode}</td>";
	
	            // turnover (ops_2)
				$str .= "<td>" . fw_input(
				    "{$prefixFull}_turnover",
				    "type='text' class='txt sum-turnover' id='{$prefixFull}_turnover'
				    style='$inputStyle width:150px; min-width:150px; max-width:150px;text-align:right;'
				    oninput=\"
				    			if (this.value === '') {
								    document.getElementById('{$prefixFull}_levy').textContent = '';
								    document.getElementById('{$prefixFull}_levy_val').value = '';
								    recalcTotals();
								};
								this.value=this.value.replace(/[^0-9.]/g,'');\" 
				    onblur=\"
				        if (this.value) {
				            let num = parseFloat(this.value.replace(/,/g,''))||0;
				            if (!isNaN(num)) {
				                this.value = num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
				                let levyAmt = (num * {$levyRate});
				                let levyFormatted = levyAmt.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
				                let levyCell = document.getElementById('{$prefixFull}_levy');
				                let levyInput = document.getElementById('{$prefixFull}_levy_val');
				                if (levyCell) levyCell.textContent = levyFormatted;
				                if (levyInput) levyInput.value = levyFormatted;
				            }
				        }
				        recalcTotals();
				    \" $disabled",
				    ($existingOps && $existingOps != 0) ? number_format($existingOps, 2, '.', ',') : ""
				) . "</td>";
	
	
	            // takeout (ops_1)
				$str .= "<td>" . fw_input(
				    "{$prefixFull}_takeout",
				    "type='text' class='txt sum-takeout' id='{$prefixFull}_takeout'
				    style='$inputStyle width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;'
				    oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');\" 
				    onblur=\"if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});recalcTotals();\" $disabled",
				    ($existingWin && $existingWin != 0) ? number_format((float)$existingWin, 2, '.', ','): ""
				) . "</td>";
	
	
	            // dividends (lic_2)
				$str .= "<td>" . fw_input(
				    "{$prefixFull}_dividends",
				    "type='text' class='txt sum-dividends' id='{$prefixFull}_dividends'
				    style='$inputStyle width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;'
				    oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');\" 
				    onblur=\"if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});recalcTotals();\" $disabled",
				    ($existingPay && $existingPay != 0) ? number_format((float)$existingPay, 2, '.', ','): ""
				) . "</td>";
	
	            // levy
	            $str .= "<td id='{$prefixFull}_levy' class='levy-cell' style='text-align:right;padding:3px;width:150px; min-width:150px; max-width:150px;'>" 
	                  . number_format($existingLevy, 2) . "
	                  </td>";
	                  
	            $str .= "<td>
	                  <input type='hidden' 
	                         name='{$prefixFull}_levy_val' 
	                         id='{$prefixFull}_levy_val' 
	                         class='levy-cell'
	                         value='" . number_format($existingLevy, 2, '.', '') . "' />
	                  </td>";
	
	            $str .= "</tr>";
	
	            $ki++;
	        }
	    }
	
	    $groupIndex += $groupIncrement;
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
				    name='new_unclaimed_0' id='new_unclaimed_0' class='txt sum-takeout'
				    value='".number_format($data1['unclaimedggr'] ?? 0, 2)."'
				    style='$inputStyle1 width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;font-size:13px;'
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
			     <td colspan='1'></td>
			    <td style='text-align:right'>
			        <input type='text'
					    name='new_unclaimed_levy_0'
					    id='new_unclaimed_levy_0'
					    class='txt'
					    value='".number_format($data1['unclaimedlevy'] ?? 0, 2)."'
					    style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;font-size:14px'
					    readonly
					$disabled/>
			    </td>
			</tr>";
			// }
	
	$str .= "
	<tr style='color:#000;font-weight:bold;'>
	    <td colspan='1' style='padding:6px;text-align:left;'>TOTAL</td>
	    <td colspan='3' style='padding:6px;text-align:left;'></td>
	    <td id='total_turnover' style='padding:6px;text-align:right;'>" . number_format($data1['total_turnover'] ?? 0, 2) . "</td>
	    <td id='total_takeout' style='padding:6px;text-align:right;'>" . number_format($data1['total_takeout'] ?? 0, 2) . "</td>
	    <td id='total_dividends' style='padding:6px;text-align:right;'>" . number_format($data1['total_dividends'] ?? 0, 2) . "</td>
	    <td id='total_levy' style='padding:6px;text-align:right;'>" . number_format($data1['total_levypayable'] ?? 0, 2) . "</td>
	</tr>
	</table>
	<br>
	<div style='font-size:13px;font-style:italic;margin-left:17px'>
	    <b>HR</b> – Horse Racing&nbsp;&nbsp;&nbsp;&nbsp;
	    <b>SB</b> – <i>Sports Betting (incl numbers)</i>&nbsp;&nbsp;&nbsp;&nbsp;
	    <b>Other</b> – Other Contingencies 
	</div><br>";
    
    
 //   $str .= "<table style='border-collapse:collapse;width:100%;font-size:14px;margin-left:15px'>";
 //   if($data1['ws_in_use']){
 //   	$wageringsystemdisplayname = $data1['ws_in_use'];
 //   }else{
 //   	$wageringsystemdisplayname = $wageringsystem;
 //   }
	// $str .= "<tr>
	//     <td style='width:40%;padding:4px;'>Approved System(s) (AS) in use:</td>
	//     <td colspan='2'>" . 
	//         fw_input('ws_in_use', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;' $disabled", $wageringsystemdisplayname ?? '') . 
	//     "</td>
	// </tr>";
	
	// $str .= "<tr>
	//     <td style='padding:4px;'>WS approved but not in use (state if \"not applicable\"):</td>
	//     <td colspan='2'>" . 
	//         fw_input('ws_not_in_use', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;' $disabled", $data1['ws_not_in_use'] ?? '') . 
	//     "</td>
	// </tr>";
	
	// $str .= "<tr>
	//     <td style='padding:4px;'>Online betting URL approved and linked to WS:</td>
	//     <td colspan='2'>" . 
	//         fw_input('online_betting_url', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;' $disabled", $data1['online_betting_url'] ?? '') . 
	//     "</td>
	// </tr>";
	
	// $str .= "<tr>
	//     <td style='padding:4px;'>Telephone betting in use (Y/N):</td>
	//     <td style='width:30%;'>" . 
	//         fw_input('telephone_betting', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;' $disabled", $data1['telephone_betting'] ?? '') . 
	//     "</td>
	//     <td rowspan='8' style='vertical-align:top;font-style:italic;padding:5px;'>*Details thereof to be provided with declaration</td>
	// </tr>";
	
	// $str .= "<tr>
	//     <td style='padding:4px;'>*Undistributed takings and Unclaimed Dividends:</td>
	//     <td>" . 
	//         fw_input('unclaimed_payouts', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;' $disabled", $data1['unclaimed_payouts'] ?? '') . 
	//     "</td>
	// </tr>";
	
	// $str .= "<tr>
	//     <td style='padding:4px;'>Number of games approved by MER:</td>
	//     <td>" . 
	//         fw_input('games_approved', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;' $disabled", $data1['games_approved'] ?? '') . 
	//     "</td>
	// </tr>";
	
	// $str .= "<tr>
	//     <td style='padding:4px;'>Number of games approved by MER but not in use:</td>
	//     <td>" . 
	//         fw_input('games_not_in_use', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;' $disabled", $data1['games_not_in_use'] ?? '') . 
	//     "</td>
	// </tr>";
	
	// $str .= "<tr>
	//     <td style='padding:4px;'>Number of terminals linked to WS:</td>
	//     <td>" . 
	//         fw_input('terminals_linked', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;' $disabled", $data1['terminals_linked'] ?? '') . 
	//     "</td>
	// </tr>";
	
	// $str .= "<tr>
	//     <td style='padding:4px;'>Number of outlets (operational):</td>
	//     <td>" . 
	//         fw_input('outlets_operational', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;' $disabled", $data1['outlets_operational'] ?? '') . 
	//     "</td>
	// </tr>";
	
	// $str .= "<tr>
	//     <td style='padding:4px;'>Number of outlets (not operational):</td>
	//     <td>" . 
	//         fw_input('outlets_not_operational', "type='text' class='txt' style='width:100%;min-width:250px; max-width:250px;border-top:transparent;border-left:transparent;border-right:transparent;border-bottom:2px solid #000;' $disabled", $data1['outlets_not_operational'] ?? '') . 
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
	function recalcTotals() {

    let totalTurnover = 0,
        totalTakeout = 0,
        totalDividends = 0,
        totalLevy = 0;

    	 const levyPercentunclaimed = parseFloat(\"$levyPercentunclaimed\") || 0;

    // Helper to clean numbers
    const val = n => parseFloat(String(n).replace(/,/g, '').trim()) || 0;

    document.querySelectorAll('.sum-turnover').forEach(el => {
        totalTurnover += val(el.value);
    });

    document.querySelectorAll('.sum-takeout').forEach(el => {
        totalTakeout += val(el.value);
    });

    document.querySelectorAll('.sum-dividends').forEach(el => {
        totalDividends += val(el.value);
    });

    // Sum levy cells
    document.querySelectorAll('.levy-cell').forEach(el => {
        totalLevy += val(el.textContent);
    });

    // -------- UNCLAIMED LEVY --------
    let unclaimedInput = document.getElementById('new_unclaimed_0');
    let unclaimed = unclaimedInput ? val(unclaimedInput.value) : 0;

    let unclaimedLevy = unclaimed * (levyPercentunclaimed / 100);

    // Update unclaimed levy field
    let unclaimedLevyField = document.getElementById('new_unclaimed_levy_0');
    if (unclaimedLevyField) {
        unclaimedLevyField.value = unclaimedLevy.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    // Add to total levy
    totalLevy += unclaimedLevy;

    // -------- TOTALS --------
    document.getElementById('total_turnover').textContent = totalTurnover.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('total_takeout').textContent = totalTakeout.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('total_dividends').textContent = totalDividends.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('total_levy').textContent = totalLevy.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}
	
	
	// Auto-run once on load
	document.addEventListener('DOMContentLoaded', recalcTotals);

	function validateForm(){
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
    
	document.addEventListener('DOMContentLoaded', function() {
	    document.querySelectorAll('.firstPremises').forEach(mainInput => {
	        const repeatClass = Array.from(mainInput.classList).find(c => c.startsWith('autoFill_'));
	        
	        const allAssociatedInputs = document.querySelectorAll('.' + repeatClass); 
	
	        const hiddenInputs = Array.from(allAssociatedInputs).filter(input => input !== mainInput);
	
	        hiddenInputs.forEach(input => input.value = mainInput.value);
	
	        mainInput.addEventListener('input', function() {
	            hiddenInputs.forEach(input => input.value = mainInput.value);
	        });
	    });
	});
    </script>";

    fw_output($str,"script");
}
?>