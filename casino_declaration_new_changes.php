
<style>
/*.divScroll {*/
/*    overflow-x: auto;*/
/*    width: 100%;*/
/*}*/

/*.divScroll table {*/
/*    border-collapse: collapse;*/
/*    min-width: 1800px;*/
/*}*/

/*.divScroll th,*/
/*.divScroll td {*/
/*    white-space: nowrap;*/
/*}*/

/*.divScroll th:first-child,*/
/*.divScroll td:first-child {*/
/*    position: sticky;*/
/*    left: 0;*/
/*    background: #fff;*/
/*    z-index: 2;*/
/*}*/

/*.divScroll th {*/
/*    position: sticky;*/
/*    top: 0;*/
/*    z-index: 3;*/
/*}*/

/*.divScroll th:first-child {*/
/*    z-index: 4;*/
/*    background: #002060;*/
/*}*/

</style>
<?php

// remittances_declarations.php
	$dovar="plumbee";
	if ($dovar != "plumbee") dovarError();
	$_POSTDATA=$_POST;
	fw_output("<script type='text/javascript'>openPopup(300,100,1100,600)</script>\n", "script");
	fw_output(popupBand("Levy Declaration", "")); 
	    

    $sql = "selrec licensenumber, industry, monthyear, recordstatus, wageringsystem, tradingname, businessname, custrefno, uploadtype
    		FROM _pb_remittancehead
            WHERE recordtype='Remittances Upload' AND id='".$_REQDATA['hid']."'";
    $data = getValueForPS($sql);

	if ($data['industry'] == 'Casino') {
    	formpageCasino($_REQDATA, $_POSTDATA, $data);
	}else {
    	$str .= "<div style='padding:10px; margin:20px 20px; border:1px solid #b28f59; background:#fff; color:#333; font-size:14px; border-radius:5px;'>
            This is " . htmlspecialchars($industry) . "
          </div>";
    	fw_output($str);
	}
	function normalizeNumber($value) {
	    if ($value === null || $value === '') {
	        return 0;
	    }
	
	    // Remove ALL commas (Indian / US)
	    $value = str_replace(',', '', $value);
	
	    // Keep only digits and decimal
	    $value = preg_replace('/[^0-9.]/', '', $value);
	
	    return $value;
	}

function formpageCasino($_REQDATA, $_POSTDATA, $data = array()) {
	$licensee  = $data['licensenumber'];
    $industry = $data['industry'];
    $wageringsystem = $data['wageringsystem'];
    $tradingname = $data['tradingname'];
    $monthyear = $data['monthyear'];
    $recordstatus = $data['recordstatus'];
    $company = $data['businessname'];
    $custrefno = $data['custrefno'];
    $uploadtype = $data['uploadtype'];

            
	// convert YYYYMM → Month YYYY
    if (preg_match("/^(\d{4})(\d{2})$/", $monthyear, $m)) {
		$month_display = date("F Y", strtotime($m[1] . "-" . $m[2] . "-01"));
    }else {
        $month_display = $monthyear;
    }
    	
	$sqlrows = "selrec lookname, looktype, txt1
	    FROM _pb_lookups
	    WHERE recordtype = 'Gambling declaration details' 
	      AND status = 'Active'
	      AND looktype = '" . $industry . "'
	    ORDER BY slno ASC";
	
	$res = PW_sql2rsPS($sqlrows);
	
	$details = [];
	while ($row = PW_fetchArray($res)) {
	    $details[] = $row['lookname'];
	}
	
	$levyspercentage = "selrec txt1 from _pb_lookups where status='Active' and looktype='Gambling Industry' and lookname='Casino'";
	$levysdata       = getValueForPS($levyspercentage);
	$levyPercent     = floatval($levysdata['txt1']);
	
    $licensee_val  = isset($_POSTDATA['licensee']) ? $_POSTDATA['licensee'] : $licensee;
	$wageringsystem_rs = PW_sql2rsPS("
	    selrec txt1 
	    from _pb_mer_installedsystems 
	    where systemtype='Wagering System' and Category='".$industry."' and status='Active'
	    and licencenumber='".$licensee_val."'
	");
	
	$wageringsystem_arr = [];
	
	if (!empty($wageringsystem_rs)) {
	    foreach ($wageringsystem_rs as $row) {
	        $wageringsystem_arr[] = $row['txt1'];
	    }
	}
	
	// printr($wageringsystem_arr);
	
	// Replace "~" with ", "
	// $wageringsystem_val = str_replace("~", ", ", $wageringsystem_val);

	
    $month_val     = isset($_POSTDATA['month']) ? $_POSTDATA['month'] : $month_display;
    $tradingname_val = isset($_POSTDATA['tradingname']) ? $_POSTDATA['tradingname'] : $tradingname;

	//$disabled = ( in_array(strtolower($recordstatus), ["open"]) && ($_SESSION['user_entitytype'] === "Sole Proprietor" || $_SESSION['user_entitytype'] === "Company Manager" || $_SESSION['user_entitytype'] === "Consultant" ) ) ? "" : "disabled";
	
	// $disabled="disabled";
	// if(($recordstatus=="Open") and ($_SESSION['user_entitytype'] == "Sole Proprietor" or  $_SESSION['user_entitytype'] == "Company Manager" or  $_SESSION['user_entitytype'] == "Consultant" )) $disabled="";
	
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

    $query = "selrec * FROM _pb_gambling_declarartions
        WHERE license_no = '$licensee_val'
          AND industry   = '$industry'
          AND month      = '$month_val'
          AND status     = 'Active'
          AND linkedid   = '".$_REQUEST['hid']."' ";
    $existingheaderdata = PW_sql2rsPS($query);
    $data = PW_fetchArray($existingheaderdata);
    
    $value = !empty($data['name']) 
        ? $data['name'] 
        : ($_SESSION['user_entityname'] ?? '');

    $existingId = $data['id'] ?? null;

    // Fetch existing lines if header exists
    $existingLines = [];
    if ($existingId) {
        $exstinglinesdata = PW_sql2rsPS("
            selrec * FROM _pb_gambling_declarartions_lines
            WHERE linkedto = '_pb_remittancehead'
              AND status   = 'Active'  and linkedid='".$_REQUEST['hid']."' "); 
        while ($row = PW_fetchArray($exstinglinesdata)) {
            $existingLines[$row['wageringsystem']][$row['details']] = $row;
        }
    }
    // $data =getValueForPS($query);

    if (isset($_POSTDATA['psubmit'])) {
        // --- Totals ---
		$total_cash = 0;
		$total_cems = 0;
		$total_levy = 0;
		
		foreach ($wageringsystem_arr as $sysIndex => $system) {
		
		    foreach ($details as $d) {
		
		        $key = strtolower(str_replace(' ', '', $d));
		
		        // Safe fetch + remove commas
		        $cash = !empty($_POSTDATA[$key.'_'.$sysIndex.'_cash']) 
		            ? floatval(str_replace(',', '', $_POSTDATA[$key.'_'.$sysIndex.'_cash'])) 
		            : 0;
		
		        $cems = !empty($_POSTDATA[$key.'_'.$sysIndex.'_cems']) 
		            ? floatval(str_replace(',', '', $_POSTDATA[$key.'_'.$sysIndex.'_cems'])) 
		            : 0;
		
		        $levy = !empty($_POSTDATA[$key.'_'.$sysIndex.'_levy_val']) 
		            ? floatval(str_replace(',', '', $_POSTDATA[$key.'_'.$sysIndex.'_levy_val'])) 
		            : 0;
		
		        $total_cash += $cash;
		        $total_cems += $cems;
		        $total_levy += $levy;
		    }
		}
		if ($existingId) {
			// --- Header update ---
			$dsHeader = [];
			$dsHeader['id']                        = $existingId;
			$dsHeader['recordtype']                = "Remittances Declarations";
			$dsHeader['license_no']                = $licensee_val;
			$dsHeader['industry']                  = $industry;
			$dsHeader['month']                     = $month_val;
			$dsHeader['signature']                 = $_POSTDATA['signature'] ?? '';
		    $dsHeader['name']                      = $_POSTDATA['sign_name'] ?? '';
		    $dsHeader['capacity']                  = $_POSTDATA['sign_capacity'] ?? '';
		    $dsHeader['date']                      = $_POSTDATA['sign_date'] ?? '';
		    $dsHeader['total_grossgambling_cash']  = $total_cash;
		    $dsHeader['total_grossgambling_cems']  = $total_cems;
		    $dsHeader['total_levypayable']         = $total_levy;
		    $dsHeader['checkbox']                  = isset($_POSTDATA['declaration']) ? 1 : 0;
		    $dsHeader['status']                    = 'Active';
		    $dsHeader['custrefno']                 = $custrefno;
		    
		   //printr($dsHeader);exit;
		    updateRecord($dsHeader, "_pb_gambling_declarartions");
		    // Update Header
		    // $lastinsertedid = $existingId;
		
		    // --- Remittance update ---
			if (!empty($_REQUEST['hid'])) {
			    $dsRemit = [];
			    $dsRemit['id']                 = $_REQUEST['hid'];
			    $dsRemit['levies_amount']      = $total_levy;
			    $dsRemit['declaration_status'] = "Submitted";
			
			    updateRecord($dsRemit, "_pb_remittancehead");
			}
		} else {
		    // INSERT HEADER
		    			
			// --- Header Data ---
			$dsHeader = [];
			$dsHeader['recordtype']                = "Remittances Declarations";
			$dsHeader['license_no']                = $licensee_val;
			$dsHeader['industry']                  = $industry;
			$dsHeader['month']                     = $month_val;
			$dsHeader['signature']                 = $_POSTDATA['signature'];
			$dsHeader['name']                      = $_POSTDATA['sign_name'];
			$dsHeader['capacity']                  = $_POSTDATA['sign_capacity'];
			$dsHeader['date']                      = $_POSTDATA['sign_date'];
			$dsHeader['total_grossgambling_cash']  = $total_cash;
			$dsHeader['total_grossgambling_cems']  = $total_cems;
			$dsHeader['total_levypayable']         = $total_levy;
			$dsHeader['checkbox']                  = isset($_POSTDATA['declaration']) ? 1 : 0;
			$dsHeader['status']                    = 'Active';
			$dsHeader['custrefno']                 = $custrefno;

		    $dsHeader['linkedid'] = $_REQUEST['hid'];
		    $dsHeader['linkedto'] = "_pb_remittancehead";
		    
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
		
        // --- Line Inserts / Updates ---
		$l = 0;
		
		foreach ($wageringsystem_arr as $sysIndex => $system) {
		
		    foreach ($details as $d) {
		    	// printr("<br><br><br><br><br>");
		    	// printr($d);

		
		        $key = strtolower(str_replace(' ', '', $d));
		
		        $lic  = $_POSTDATA[$key.'_'.$sysIndex.'_lic']  ?? '';
		        $ops  = $_POSTDATA[$key.'_'.$sysIndex.'_ops']  ?? '';
		        $cash = normalizeNumber($_POSTDATA[$key.'_'.$sysIndex.'_cash'] ?? '');
		        $cems = normalizeNumber($_POSTDATA[$key.'_'.$sysIndex.'_cems'] ?? '');
		        $levy = normalizeNumber($_POSTDATA[$key.'_'.$sysIndex.'_levy_val'] ?? '');
		        // printr($key.'_'.$sysIndex.'_levy_val');
		        // printr($_POSTDATA);
		        // OPTIONAL: store system name
		        $wageringSystem = $system;
		        if ($existingLines[$wageringSystem][$d]) {
		        	
		
		            $lineId = $existingLines[$wageringSystem][$d]['id'];
		
		            $dsLine = [];
		            $dsLine['id']              = $lineId;
		            $dsLine['details']         = $d;
		            $dsLine['wageringsystem']  = $wageringSystem;
		            $dsLine['lic_1']           = $lic;
		            $dsLine['ops_1']           = $ops;
		            $dsLine['grossgambling1']  = $cash;
		            $dsLine['grossgambling2']  = $cems;
		            $dsLine['levypayable']     = $levy;
		            updateRecord($dsLine, "_pb_gambling_declarartions_lines");
		
		        } else {
		
		            $dsLine = [];
		            $dsLine['recordtype']      = "Remittances Declarations Lines";
		            $dsLine['linkedid']        = $_REQUEST['hid'];
		            $dsLine['linkedto']        = '_pb_remittancehead';
		            $dsLine['details']         = $d;
		            $dsLine['wageringsystem']  = $wageringSystem;
		            $dsLine['lic_1']           = $lic;
		            $dsLine['ops_1']           = $ops;
		            $dsLine['grossgambling1']  = $cash;
		            $dsLine['grossgambling2']  = $cems;
		            $dsLine['levypayable']     = $levy;
		            $dsLine['status']          = 'Active';
		
		            insertRecord($dsLine, "_pb_gambling_declarartions_lines");
		            $l++;
		        }
		    }
		}

	    if($l > 0){
	    	 $_SESSION['postbackMsg']= "Declaration Submited Successfully";
		    fw_output("\n<script>o=parent.frames['listf'];o.location.reload();</script>\n","script");
	    }
	    
        // mark removed lines as inactive
        foreach ($existingLines as $d => $lineRow) {
            $key = strtolower(str_replace(' ', '', $d));
            if (!isset($_POSTDATA[$key.'_'.$sysIndex.'_lic']) && !isset($_POSTDATA[$key.'_'.$sysIndex.'_cash'])) {
                updateRecord(['status' => 'Inactive'], "_pb_gambling_declarartions_lines", "id = '".$lineRow['id']."'");
            }
        }

        $msg = "<div style='text-align:left;color:green;font-weight:bold;margin-left:25px'>
              Declaration ".($existingId ? "Updated" : "Submitted")." Successfully!
            </div>";
    }
    

    $query = "selrec * FROM _pb_gambling_declarartions
        		WHERE license_no = '$licensee_val'
        			AND industry   = '$industry'
        			AND month      = '$month_val'
        			AND status     = 'Active' and linkedid='".$_REQUEST['hid']."' ";

    $existingheaderdata = PW_sql2rsPS($query);
    $data = PW_fetchArray($existingheaderdata);
    $existingId = $data['id'] ?? null;

    // Fetch existing lines if header exists
    $existingLines = [];
    if ($existingId) {
        $exstinglinesdata = PW_sql2rsPS("
            selrec * FROM _pb_gambling_declarartions_lines
            WHERE linkedto = '_pb_remittancehead'
              AND status   = 'Active' and linkedid='".$_REQUEST['hid']."' ");
              
        while ($row = PW_fetchArray($exstinglinesdata)) {
            $existingLines[$row['wageringsystem']][$row['details']] = $row;
        }
    }
   $checkbox = $data['checkbox'] ?? 0;
   $checkedAttr = ($checkbox == 1) ? "checked" : "";
   
    $imgeattachdata = getValueForPS("selrec att.encfilename from _pb_attachments att inner join _pb_setup setup on setup.id = att.linkedid and setup.status='Active' where att.subject='Declarations logo' ");
    $str = "
    	<div id='printtable' class='container'>
    	".formTagOpen("f1 onsubmit=\"return onFormSubmit();\"")."
    
    	<h3 align='center' style='margin-top:50px;'><b>CASINO MONTHLY DECLARATION</b></h3>
    	<br>
    	$msg
    	<!-- Licensee / Reference / Month box -->
    	 <table border='0' style='border-collapse:collapse;font-size:14px;margin-left:10px; width:100%;'>
    		<tr>
        		<div id='error_message' style='color:red;font-size:14px;margin-bottom:10px;margin-left:27px'></div>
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
            		<img style='margin-left:72%; max-width:80%; height:150px;' src='".APPFULLPATH."do.php?".pw_enc("pw=Fw_imageview.php&rq1=".$imgeattachdata)."'>
        		</td>
			</tr>
			</table>

    <br>
<div class='divScroll'><table border=1 style='border-collapse:collapse;border-color:#000;width:100%;font-size:12px;text-align:center;'>

<tr style='background:#002060;color:#fff;'>
    <th rowspan='3' style='padding:3px;width:200px;font-size:13px'>Wagering System</th>
    <th colspan='13' style='padding: 8px 8px 8px 5px;font-size:14px'>TABLES</th>
</tr>

<tr style='background:#002060;color:#fff;'>
    <th colspan='10'></th>
</tr>

<tr style='background:#002060;color:#fff;padding:10px;font-size:12px'>
    <th style='padding:5px;'>Licensed</th>
    <th>Operational</th>
    <th>Closing Float</th>
    <th>Credits</th>
    <th>Drop</th>
    <th>Fills</th>
    <th>Opening Float</th>
    <th>Cash</th>
    <th>GGR</th>
    <th>Unclaimed</th>
    <th>Levy Payable</th>
</tr>";

$systems = $wageringsystem_arr;
$sysIndex = 0;

foreach ($systems as $system) {

    $wageringsystem = trim($system);

    $validDetails = array_filter($details, function($d){
        return !in_array($d, ['Sliding Scale','Unclaimed Winning','Unclaimed Credits']);
    });

    $tableDetails = array_filter($validDetails, function($d){
        return $d != 'Slots';
    });

    $rowspan = count($tableDetails) + 3;
    $firstRow = true;

    foreach ($tableDetails as $d) {

        $key = strtolower(str_replace(' ', '', $d));
        $line = $existingLines[$wageringsystem][$d] ?? [];
        $groupClass = "sys_".$sysIndex;

        $str .= "<tr>";

        if ($firstRow) {
            $str .= "<td rowspan='{$rowspan}' style='font-weight:bold;padding:12px'>$wageringsystem</td>";
            $firstRow = false;
        }

        // Licensed
        $str .= "<td>".fw_input($key.'_'.$sysIndex.'_lic',"class='txt sum-lic {$groupClass}-lic' style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;'oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();calcSystemTotal($sysIndex);validateLicOps('$key');\" $disabled",$line['lic_1'] ?? "")."</td>";

        // Operational
        $str .= "<td>".fw_input($key.'_'.$sysIndex.'_ops',"class='txt sum-ops {$groupClass}-ops' style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;' oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();calcSystemTotal($sysIndex);validateLicOps('$key');\" $disabled",$line['ops_1'] ?? "")."</td>";

        // Closing Float
        $str .= "<td>".fw_input($key.'_'.$sysIndex.'_closing',"class='txt sum-closing {$groupClass}-closing' style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;'  oninput=\"this.value=this.value.replace(/[^0-9]/g,'');calcRowGGR('$key', $sysIndex);recalcTotals();calcSystemTotal($sysIndex);validateLicOps('$key');\" $disabled",$line['closing_float'] ?? "")."</td>";

        // Credits
        $str .= "<td>".fw_input($key.'_'.$sysIndex.'_credits',"class='txt sum-credits {$groupClass}-credits' style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;' oninput=\"this.value=this.value.replace(/[^0-9]/g,'');calcRowGGR('$key', $sysIndex);recalcTotals();calcSystemTotal($sysIndex);validateLicOps('$key');\" $disabled",$line['credits'] ?? "")."</td>";

        // Drop
        $str .= "<td>".fw_input($key.'_'.$sysIndex.'_drop',"class='txt sum-drop {$groupClass}-drop' style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;' oninput=\"this.value=this.value.replace(/[^0-9]/g,'');calcRowGGR('$key', $sysIndex);recalcTotals();calcSystemTotal($sysIndex);validateLicOps('$key');\" $disabled",$line['drop_val'] ?? "")."</td>";

        // Fills
        $str .= "<td>".fw_input($key.'_'.$sysIndex.'_fills',"class='txt sum-fills {$groupClass}-fills' style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;' oninput=\"this.value=this.value.replace(/[^0-9]/g,'');calcRowGGR('$key', $sysIndex);recalcTotals();calcSystemTotal($sysIndex);validateLicOps('$key');\" $disabled",$line['fills'] ?? "")."</td>";

        // Opening Float
        $str .= "<td>".fw_input($key.'_'.$sysIndex.'_opening',"class='txt sum-opening {$groupClass}-opening' style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;' oninput=\"this.value=this.value.replace(/[^0-9]/g,'');calcRowGGR('$key', $sysIndex);recalcTotals();calcSystemTotal($sysIndex);validateLicOps('$key');\" $disabled",$line['opening_float'] ?? "")."</td>";

        // Cash GGR
        $str .= "<td>".fw_input($key.'_'.$sysIndex.'_cash',"class='txt sum-cash {$groupClass}-cash' style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;' oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();calcSystemTotal($sysIndex);validateLicOps('$key');\" $disabled",$line['grossgambling1'] ?? "")."</td>";

		$str .= "<td 
		    id='{$key}_{$sysIndex}_cems' 
		    class='sum-cems {$groupClass}-cems'
		    style='width:150px; min-width:150px; max-width:150px;text-align:right;'>
		    " . number_format($line['grossgambling2'] ?? 0, 2) . "
			<input type='hidden'
		        id='{$key}_{$sysIndex}_cems_val'
		        name='{$key}_{$sysIndex}_cems_val'
		        value='" . ($line['grossgambling2'] ?? 0) . "' />
		</td>";

        	$str .= "<td>".fw_input($key.'_'.$sysIndex.'unclaimed',"class='txt sum-unclaimed {$groupClass}-unclaimed' style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;' oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();calcSystemTotal($sysIndex);validateLicOps('$key');\" $disabled",$line['unclaimed'] ?? "")."</td>";
        
            // Levy display
			$str .= "<td id='{$key}_{$sysIndex}_levy' style='width:100px; min-width:100px; max-width:100px;text-align:right;'><span style='margin-right:20px'>".$line['levypayable']."</span></td>";
			
			$str .= "<td>
			    <input type='hidden'
			        class='sum-levy {$groupClass}-levy'
			        name='{$key}_{$sysIndex}_levy_val'	
			        id='{$key}_{$sysIndex}_levy_val'
			        value='" . ($line['levypayable'] ?? "") . "' />
			</td>";

        $str .= "</tr>";
    }

    $str .= "<tr style='background:#002060;color:#fff;'>
        <th colspan='11' style='padding: 2px 2px 2px 5px;font-size:14px'>SLOTS</th>
    </tr>

    <tr style='background:#002060;color:#fff;padding:5px;'>
        <th>Licensed</th>
        <th>Operational</th>
        <th>In Meter</th>
        <th>Out Meter</th>
        <th>Jackpot</th>
        <th>Adjustments</th>
        <th></th>
        <th>Cash</th>
        <th>GGR</th>
        <th>Unclaimed</th>
        <th>Levy Payable</th>
        <th></th>
    </tr>";

    $slotLine = $existingLines[$wageringsystem]['Slots'] ?? [];
    $key = 'slots';
    $groupClass = "sys_".$sysIndex;

    $str .= "<tr>";

    $str .= "<td>".fw_input($key.'_'.$sysIndex.'_lic',"class='txt sum-lic {$groupClass}-lic' style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;' oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();calcSystemTotal($sysIndex);validateLicOps('$key');\" $disabled",$slotLine['lic_1'] ?? "")."</td>";
    $str .= "<td>".fw_input($key.'_'.$sysIndex.'_ops',"class='txt sum-ops {$groupClass}-ops' style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;' oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();calcSystemTotal($sysIndex);validateLicOps('$key');\" $disabled",$slotLine['ops_1'] ?? "")."</td>";

    $str .= "<td>".fw_input($key.'_'.$sysIndex.'_in',"class='txt sum-closing' style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;' oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();calcSystemTotal($sysIndex);validateLicOps('$key');\" $disabled",$slotLine['in_meter'] ?? "")."</td>";
    $str .= "<td>".fw_input($key.'_'.$sysIndex.'_out',"class='txt sum-credits' style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;' oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();calcSystemTotal($sysIndex);validateLicOps('$key');\" $disabled",$slotLine['out_meter'] ?? "")."</td>";
    $str .= "<td>".fw_input($key.'_'.$sysIndex.'_jackpot',"class='txt sum-drop' style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;' oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();calcSystemTotal($sysIndex);validateLicOps('$key');\" $disabled",$slotLine['jackpot'] ?? "")."</td>";
    $str .= "<td>".fw_input($key.'_'.$sysIndex.'_adjust',"class='txt sum-fills' style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;' oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();calcSystemTotal($sysIndex);validateLicOps('$key');\" $disabled",$slotLine['adjustments'] ?? "")."</td>";
    
    $str.="<td></td>";

    $str .= "<td>".fw_input($key.'_'.$sysIndex.'_cash',"class='txt sum-cash {$groupClass}-cash' style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;' oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();calcSystemTotal($sysIndex);validateLicOps('$key');\" $disabled",$slotLine['grossgambling1'] ?? "")."</td>";
	$str .= "<td>" . fw_input(
			    $key.'_'.$sysIndex.'_cems',
			    "type='text' 
			    class='txt sum-cems {$groupClass}-cems' 
			    id='$key.'_'.$sysIndex.'_cems''
			    style='width:150px; min-width:150px; max-width:150px;text-align:right;border:transparent;'
			
			    oninput=\"
			        this.value=this.value.replace(/[^0-9.]/g,''); 
			        recalcTotals();
			        calcSystemTotal($sysIndex);
			    \"
			
			    onblur=\"
			        calculateLevy('{$key}', " . ($levyPercent / 100) . ");
			
			        if(this.value){
			            this.value=parseFloat(this.value.replace(/,/g,''))
			                .toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
			        }
			
			        if (this.value) {
			            let num = parseFloat(this.value.replace(/[^0-9.]/g,''));
			            if (!isNaN(num)) {
			                let levyPercent = " . ($levyPercent / 100) . ";
			                let levyAmt = num * levyPercent;
			
			                let levyFormatted = levyAmt.toLocaleString('en-US', { 
			                    minimumFractionDigits: 2, 
			                    maximumFractionDigits: 2 
			                });
			
							let levyCell = document.getElementById('{$key}_{$sysIndex}_levy');
							let levyInput = document.getElementById('{$key}_{$sysIndex}_levy_val');
			
			                if (levyCell) levyCell.textContent = levyFormatted;
			                if (levyInput) levyInput.value = levyAmt;
			            }
			        }
			
			        recalcTotals();
			        calcSystemTotal($sysIndex);
			    \"
			
			    $disabled",
			    $line['grossgambling2'] ?? ""
			) . "</td>";

        	$str .= "<td>".fw_input($key.'_'.$sysIndex.'unclaimed',"class='txt sum-unclaimed {$groupClass}-unclaimed' style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right;' oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();calcSystemTotal($sysIndex);validateLicOps('$key');\" $disabled",$line['unclaimed'] ?? "")."</td>";
        
            // Levy display
			$str .= "<td id='{$key}_{$sysIndex}_levy' style='width:100px; min-width:100px; max-width:100px;text-align:right;'><span style='margin-right:20px'>".$line['levypayable']."</span></td>";
			
			$str .= "<td>
			    <input type='hidden'
			        class='sum-levy {$groupClass}-levy'
			        name='{$key}_{$sysIndex}_levy_val'	
			        id='{$key}_{$sysIndex}_levy_val'
			        value='" . ($line['levypayable'] ?? "") . "' />
			</td>";
    
    $str .= "</tr>";

    $sysIndex++;
}
	
	$str .= "
	<tr style='background:#d9edf7;font-weight:bold;'>
	    <td>TOTAL</td>
	
	    <td>".fw_input('total_lic', "id='total_lic' disabled style='text-align:right;border:transparent;'")."</td>
	    <td>".fw_input('total_ops', "id='total_ops' disabled style='text-align:right;border:transparent;'")."</td>
	
	    <td>".fw_input('total_closing', "id='total_closing' disabled style='text-align:right;border:transparent;'")."</td>
	    <td>".fw_input('total_credits', "id='total_credits' disabled style='text-align:right;border:transparent;'")."</td>
	    <td>".fw_input('total_drop', "id='total_drop' disabled style='text-align:right;border:transparent;'")."</td>
	    <td>".fw_input('total_fills', "id='total_fills' disabled style='text-align:right;border:transparent;'")."</td>
	    <td>".fw_input('total_opening', "id='total_opening' disabled style='text-align:right;border:transparent;'")."</td>
	
	    <td>".fw_input('total_cash', "id='total_cash' disabled style='text-align:right;border:transparent;'")."</td>
	    <td>".fw_input('total_cems', "id='total_cems' disabled style='text-align:right;border:transparent;'")."</td>
	
	    <td>".fw_input('total_unclaimed', "id='total_unclaimed' disabled style='text-align:right;border:transparent;'")."</td>
	    <td>".fw_input('total_levy', "id='total_levy' disabled style='text-align:right;border:transparent;'")."</td>
	</tr>";
   $str .= " </table></div>

    <br>


    <br>
    <div id='errorMsg' style='width:900px;margin:0 auto;font-size:14px;color:red;text-align:left;display:none;'></div>
    <div style='width:900px;margin:0 auto;font-size:14px;line-height:1.6;'>
        <label style='display:flex;align-items:flex-start;gap:8px;cursor:pointer;'>
            <input type='checkbox' name='declaration' value='1' style='margin-top:4px;' $disabled $checkedAttr>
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
                ".fw_input('sign_capacity', "type='text' class='txt' style='border:1px solid #000;' $disabled", $data['capacity'] ?? "")."
            </td>
       </tr>
     <tr> <td colspan=3 style='padding:5px;'> <b>DATE:</b><br> ".fw_input('sign_date', "type='date' class='txt' style='border:1px solid #000;' max='" . date('Y-m-d') . "' $disabled", $data['date'] ?? date('Y-m-d'))." </td> </tr>
    </table>

    <br>
	<div style='text-align:center;'>";
    
	if($disabled!='disabled'){
	    $str .=	fw_input(	
	            'psubmit',
	            "type='submit' class='btn btn-xs btn-primary' onclick=\"return validateForm();\"",
	            ($existingId ? "Update" : "Submit")
	          )."&nbsp;&nbsp;";
	}
	$str .="
	</div>

<script>


function calcRowGGR(key, sysIndex) {

    let closing  = parseNumeric(document.getElementById(key + \"_\" + sysIndex + \"_closing\")?.value);
    let opening  = parseNumeric(document.getElementById(key + \"_\" + sysIndex + \"_opening\")?.value);
    let credits  = parseNumeric(document.getElementById(key + \"_\" + sysIndex + \"_credits\")?.value);
    let drop     = parseNumeric(document.getElementById(key + \"_\" + sysIndex + \"_drop\")?.value);
    let fills    = parseNumeric(document.getElementById(key + \"_\" + sysIndex + \"_fills\")?.value);

    // GGR Formula
    let ggr = (closing - opening) + credits - (drop - fills);

    if (isNaN(ggr)) ggr = 0;

    let formatted = ggr.toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

	let cemsCell  = document.getElementById(key + \"_\" + sysIndex + \"_cems\");
	let cemsInput = document.getElementById(key + \"_\" + sysIndex + \"_cems_val\");
	
	if (cemsCell) {
	    cemsCell.textContent = formatted;
	}
	
	if (cemsInput) {
	    cemsInput.value = ggr;
	}

    calculateLevy(key, LEVY_PERCENT);

    recalcTotals();
}

function calculateLevy(key, levyPercent) {

    let cemsInputs = document.querySelectorAll(\"[id^='\" + key + \"_'][id$='_cems_val']\");

    cemsInputs.forEach(function(input) {

        let idParts = input.id.split(\"_\");
        let sysIndex = idParts[1]; // key_sysIndex_cems_val

        let cemsVal = parseFloat(input.value || 0);
        if (isNaN(cemsVal)) cemsVal = 0;

        let levyAmt = cemsVal * levyPercent;
       alert(levyAmt);
        let levyFormatted = levyAmt.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        let levyCell = document.getElementById(key + \"_\" + sysIndex + \"_levy\");
        let levySpan = levyCell ? levyCell.querySelector(\"span\") : null;

        if (levySpan) levySpan.textContent = levyFormatted;

        let levyInput = document.getElementById(key + \"_\" + sysIndex + \"_levy_val\");
        if (levyInput) levyInput.value = levyAmt;

    });
}

function calcSystemTotal(index) {

    let lic = 0, ops = 0, cash = 0, cems = 0, levy = 0;

    document.querySelectorAll('.sys_'+index+'-lic').forEach(el => lic += parseNumeric(el.value));
    document.querySelectorAll('.sys_'+index+'-ops').forEach(el => ops += parseNumeric(el.value));
    document.querySelectorAll('.sys_'+index+'-cash').forEach(el => cash += parseNumeric(el.value));
    document.querySelectorAll('.sys_'+index+'-cems').forEach(el => cems += parseNumeric(el.value));
    document.querySelectorAll('.sys_'+index+'-levy').forEach(el => levy += parseNumeric(el.value));

    const nfInt = new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 });
    const nfDec = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    document.getElementById('sys_'+index+'_lic').value = nfInt.format(lic);
    document.getElementById('sys_'+index+'_ops').value = nfInt.format(ops);
    document.getElementById('sys_'+index+'_cash').value = nfDec.format(cash);
    document.getElementById('sys_'+index+'_cems').value = nfDec.format(cems);
    document.getElementById('sys_'+index+'_levy').value = nfDec.format(levy);

    calcGrandTotal();
}

function calcGrandTotal() {

    let lic = 0, ops = 0, cash = 0, cems = 0, levy = 0;

    document.querySelectorAll('[id^=\"sys_\"][id$=\"_lic\"]').forEach(el => lic += parseNumeric(el.value));
    document.querySelectorAll('[id^=\"sys_\"][id$=\"_ops\"]').forEach(el => ops += parseNumeric(el.value));
    document.querySelectorAll('[id^=\"sys_\"][id$=\"_cash\"]').forEach(el => cash += parseNumeric(el.value));
    document.querySelectorAll('[id^=\"sys_\"][id$=\"_cems\"]').forEach(el => cems += parseNumeric(el.value));
    document.querySelectorAll('[id^=\"sys_\"][id$=\"_levy\"]').forEach(el => levy += parseNumeric(el.value));

    const nfInt = new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 });
    const nfDec = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    if (document.getElementById('grand_lic')) document.getElementById('grand_lic').value = nfInt.format(lic);
    if (document.getElementById('grand_ops')) document.getElementById('grand_ops').value = nfInt.format(ops);
    if (document.getElementById('grand_cash')) document.getElementById('grand_cash').value = nfDec.format(cash);
    if (document.getElementById('grand_cems')) document.getElementById('grand_cems').value = nfDec.format(cems);
    if (document.getElementById('grand_levy')) document.getElementById('grand_levy').value = nfDec.format(levy);
}
window.onload = function() {
    recalcTotals();

    let totalSystems = document.querySelectorAll('[id^=\"sys_\"][id$=\"_lic\"]').length;

    for (let i = 0; i < totalSystems; i++) {
        calcSystemTotal(i);
    }

    calcGrandTotal(); 
};
    // If you want console debugging set to true
    const __DEBUG_RECALC = false;

    function parseNumeric(str) {
        if (!str) return 0;
        // Remove commas and any non-numeric except dot/minus
        let cleaned = String(str).replace(/,/g, '').replace(/[^0-9.\-]/g, '');
        let val = parseFloat(cleaned);
        return isNaN(val) ? 0 : val;
    }

function parseNumeric(val) {
    if (!val) return 0;

    val = val.toString().replace(/,/g, '').trim();

    return isNaN(val) ? 0 : parseFloat(val);
}

function recalcTotals() {

    let licTotal = 0,
        opsTotal = 0,
        closingTotal = 0,
        creditsTotal = 0,
        dropTotal = 0,
        fillsTotal = 0,
        openingTotal = 0,
        cashTotal = 0,
        cemsTotal = 0,
        unclaimedTotal = 0,
        levyTotal = 0;


    document.querySelectorAll('.sum-lic').forEach(inp => {
        licTotal += parseNumeric(inp.value);
    });

    document.querySelectorAll('.sum-ops').forEach(inp => {
        opsTotal += parseNumeric(inp.value);
    });

    document.querySelectorAll('.sum-closing').forEach(inp => {
        closingTotal += parseNumeric(inp.value);
    });

    document.querySelectorAll('.sum-credits').forEach(inp => {
        creditsTotal += parseNumeric(inp.value);
    });

    document.querySelectorAll('.sum-drop').forEach(inp => {
        dropTotal += parseNumeric(inp.value);
    });

    document.querySelectorAll('.sum-fills').forEach(inp => {
        fillsTotal += parseNumeric(inp.value);
    });

    document.querySelectorAll('.sum-opening').forEach(inp => {
        openingTotal += parseNumeric(inp.value);
    });

    document.querySelectorAll('.sum-unclaimed').forEach(inp => {
        unclaimedTotal += parseNumeric(inp.value);
    });

    document.querySelectorAll('.sum-cash').forEach(inp => {
        cashTotal += parseNumeric(inp.value);
    });

    document.querySelectorAll('.sum-cems').forEach(inp => {
        cemsTotal += parseNumeric(inp.value);
    });

    document.querySelectorAll('.sum-levy, [id$=\"_levy_hidden\"]').forEach(inp => {
        levyTotal += parseNumeric(inp.value);
    });


    const nfInt = new Intl.NumberFormat('en-US', {
        maximumFractionDigits: 0
    });

    const nfDec = new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });


    setValue('total_lic', nfInt.format(licTotal));
    setValue('total_ops', nfInt.format(opsTotal));

    setValue('total_closing', nfDec.format(closingTotal));
    setValue('total_credits', nfDec.format(creditsTotal));
    setValue('total_drop', nfDec.format(dropTotal));
    setValue('total_fills', nfDec.format(fillsTotal));
    setValue('total_opening', nfDec.format(openingTotal));

    setValue('total_cash', nfDec.format(cashTotal));
    setValue('total_cems', nfDec.format(cemsTotal));

    setValue('total_unclaimed', nfDec.format(unclaimedTotal));
    setValue('total_levy', nfDec.format(levyTotal));


    if (typeof __DEBUG_RECALC !== \"undefined\" && __DEBUG_RECALC) {
        console.log(\"Totals:\", {
            licTotal,
            opsTotal,
            closingTotal,
            creditsTotal,
            dropTotal,
            fillsTotal,
            openingTotal,
            cashTotal,
            cemsTotal,
            unclaimedTotal,
            levyTotal
        });
    }
}


function setValue(id, value) {
    let el = document.getElementById(id);
    if (el) el.value = value;
}

    function formatAndRecalc(el) {
        // Format input (retain 2 decimals) and then recalc totals
        let num = parseNumeric(el.value);
        const nf = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        el.value = nf.format(num);
        recalcTotals();
    }

    // ensure totals computed after DOM load
    document.addEventListener('DOMContentLoaded', function() {
        // If server-loaded values are not formatted uniformly, attempt to normalize them:
        document.querySelectorAll('.sum-cash, .sum-cems, .sum-levy').forEach(i => {
            if (i.value) {
                let n = parseNumeric(i.value);
                i.value = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(n);
            }
        });
        recalcTotals();
        
        $autoLevyJS
    });

	function validateLicOps(key) {
	    let lic = document.getElementById(key + '_lic');
	    let ops = document.getElementById(key + '_ops');
	    let errorDiv = document.getElementById('error_message');
	
	    let licVal = parseInt(lic.value || 0, 10);
	    let opsVal = parseInt(ops.value || 0, 10);
	
	    if (opsVal > licVal) {
	        errorDiv.innerText = 'Error: Operational equipment must be less than or equal to licensed equipment.';
	        ops.focus();
	    } else {
	        errorDiv.innerText = ''; // clear error when valid
	    }
	}
function validateForm() {

    let errorLic = document.getElementById('error_message');
    errorLic.innerText = \"\";

    // FIX: Use normal loop instead of forEach
    let licFields = document.querySelectorAll(\"input[id$='_lic']\");

    for (let i = 0; i < licFields.length; i++) {

        let lic = licFields[i];
        let key = lic.id.replace('_lic', '');
        let ops = document.getElementById(key + '_ops');

        if (ops) {
            let licVal = parseInt((lic.value || '0').replace(/,/g, ''), 10);
            let opsVal = parseInt((ops.value || '0').replace(/,/g, ''), 10);

            if (opsVal > licVal) {
                errorLic.innerText =
                    'Error: Operational equipment must be less than or equal to licensed equipment.';
                ops.focus();
                return false;   // <-- NOW IT STOPS HERE
            }
        }
    }	

    // ------------------------------------
    // Footer validation (only runs if above passed)
    // ------------------------------------

    let name     = document.getElementsByName('sign_name')[0].value.trim();
    let capacity = document.getElementsByName('sign_capacity')[0].value.trim();
    let date     = document.getElementsByName('sign_date')[0].value.trim();
    let checkbox = document.getElementsByName('declaration')[0].checked;

    let errorDiv = document.getElementById('errorMsg');
    errorDiv.style.display = 'none';
    errorDiv.innerHTML = '';

    let errors = [];
    if (name === '')     errors.push('Name is required');
    if (capacity === '') errors.push('Capacity is required');
    if (date === '')     errors.push('Date is required');
    if (!checkbox)       errors.push('Declaration must be accepted');

    if (errors.length > 0) {
        errorDiv.innerHTML = errors.join('<br>');
        errorDiv.style.display = 'block';
        return false;
    }

    return true;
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


    </script>
	    
    ".formTagClose()."
    </div>
    ";

    fw_output($str,"script");
}

function formatIndianNumber($number) {
	$number = number_format((float)$number, 2, '.', ''); // Ensure 2 decimal places
	$parts = explode('.', $number);	
	$integer = $parts[0];
	$decimal = isset($parts[1]) ? '.' . $parts[1] : '';
		
	$last3 = substr($integer, -3);
	$rest = substr($integer, 0, -3);
	if ($rest != '') {
		$last3 = ',' . $last3;
		$rest = preg_replace("/\B(?=(\d{2})+(?!\d))/", ",", $rest);
	}
	return $rest . $last3 . $decimal;
}

?>
