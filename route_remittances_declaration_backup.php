
<style>

.mandatory3 {
    padding: 3px;
    margin-top: 3px;
    margin-bottom: -16px;
    float: left;
}

</style>


<?php

// remittances_declarations.php
	$dovar="plumbee";
	if ($dovar != "plumbee") dovarError();
	$_POSTDATA=$_POST;
	fw_output("<script type='text/javascript'>openPopup(100,100,1400,600)</script>\n", "script");
	fw_output(popupBand("Levy Declaration", "")); 
	    
    $sql = "selrec licensenumber, industry, monthyear, recordstatus, wageringsystem, tradingname, businessname, custrefno, uploadtype
    		FROM _pb_remittancehead
            WHERE recordtype='Remittances Upload' AND id='".$_REQDATA['hid']."'";
    $data = getValueForPS($sql);

	if($data['industry'] == 'Route'){
		formpagerouteoperator($_REQDATA, $_POSTDATA, $data);
	}else {
    	$str .= "<div style='padding:10px; margin:20px 20px; border:1px solid #b28f59; background:#fff; color:#333; font-size:14px; border-radius:5px;'>
            This is " . htmlspecialchars($industry) . "
          </div>";
    	fw_output($str);
	}
	
	function formpagerouteoperator($_REQDATA, $_POSTDATA, $data = array()) {
    $licensee        = $data['licensenumber'] ?? '';
    $industry        = $data['industry'] ?? '';
    $wageringsystem  = $data['wageringsystem'] ?? '';
    $tradingname     = $data['tradingname'] ?? '';
    $monthyear       = $data['monthyear'] ?? '';
    $recordstatus    = $data['recordstatus'] ?? '';
    $company = $data['businessname'];
    $custrefno = $data['custrefno'];
    $uploadtype = $data['uploadtype'];
    
    $routelicenced = getValueForPS("selrec * from _pb_certificates where Licence_No='".$licensee."' and industry='Gambling' and Consumption_Code='".$industry."'");

    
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
	
	if($disabled!='disabled'){
	 $madaretary	="<img src=\"res/images/mandatory.png\" border=\"0\" title=\"Mandatory\" class=\"mandatory2\">";
	}
	
	if($disabled!='disabled'){
	 $madaretary1	="<img src=\"res/images/mandatory.png\" border=\"0\" title=\"Mandatory\" class=\"mandatory3\">";
	}
	
	$wageringsystem_rs = PW_sql2rsPS("
	    selrec txt1 
	    from _pb_mer_installedsystems 
	    where (systemtype='Wagering System' OR systemtype='Wagering record keeping software') and Category='".$industry."' and status='Active'
	    and licencenumber='".$licensee."'
	");
	
	$wageringsystem_arr = [];
	
	if (!empty($wageringsystem_rs)) {
	    foreach ($wageringsystem_rs as $row) {
	        $wageringsystem_arr[] = $row['txt1'];
	    }
	}
	// printr($wageringsystem_arr);

    // Convert YYYYMM → Month YYYY
    $month_display = preg_match("/^(\d{4})(\d{2})$/", $monthyear, $m) ? date("F Y", strtotime($m[1]."-".$m[2]."-01")) : $monthyear;

    // Levy percentage
    $levyspercentage = "selrec txt1 from _pb_lookups where status='Active' and looktype='Gambling Industry' and lookname='ISO'";
    $levysdata       = getValueForPS($levyspercentage);
    
    // $levyPercent     = floatval($levysdata['txt1']);

    $licensee_val       = $_POSTDATA['licensee'] ?? $licensee;
    $wageringsystem_val = str_replace("~", ", ", $_POSTDATA['wageringsystem'] ?? $wageringsystem);
    $month_val          = $_POSTDATA['month'] ?? $month_display;
    $tradingname_val    = $_POSTDATA['tradingname'] ?? $tradingname;

    // Fetch existing header and lines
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
	
	if ($existingId) {
	
	    $exstinglinesdata = PW_sql2rsPS("
	        selrec * FROM _pb_gambling_declarartions_lines
	        WHERE linkedto = '_pb_remittancehead'
	          AND status   = 'Active'
	          AND linkedid = '".$_REQUEST['hid']."'
	        ORDER BY slno
	    "); 
	
	    while ($row = PW_fetchArray($exstinglinesdata)) {
	        $existingLines[] = $row;
	    }
	}
    
    
	if (isset($_POSTDATA['psubmit'])) {
		$total_mach_lic = 0;
		$total_mach_op  = 0;
		$total_site_lic = 0;
		$total_site_op  = 0;
		$total_cash     = 0;
		$total_cems     = 0;
		$total_adj      = 0;
		$total_levy     = 0;
		
		$slno = 0;
		foreach ($existingLines as $line) {
		    $Idexist = $_POSTDATA['line_id_exist' . $slno] ?? ''; 
		    $oldId   = $_POSTDATA['old_line_id_' . $slno] ?? '';  
		    if (empty($oldId)) {
		        if (!empty($Idexist)) {
		    	     $decodedId = pw_dec($Idexist);
		           
		            $delSql = "delrec FROM _pb_gambling_declarartions_lines WHERE id='" . $decodedId . "'";
		            
		            PW_execute($delSql);
		        }
		        $slno++;
		        continue;
		    }
			
		    // Normal Update
		    if (!empty($oldId)) {
		        $lineid = pw_dec($oldId);
		
		        $key = "line{$slno}";
		
		        $name     = trim($_POSTDATA[$key.'_name'] ?? $line['details']);
		        $name = html_entity_decode($name,ENT_QUOTES);
		        $machLic  = floatval(str_replace(',', '', $_POSTDATA[$key.'_mach_lic'] ?? 0));
		        $machOp   = floatval(str_replace(',', '', $_POSTDATA[$key.'_mach_op'] ?? 0));
		        $siteLic  = floatval(str_replace(',', '', $_POSTDATA[$key.'_site_lic'] ?? 0));
		        $siteOp   = floatval(str_replace(',', '', $_POSTDATA[$key.'_site_op'] ?? 0));
		        $cash     = floatval(str_replace(',', '', $_POSTDATA[$key.'_cash'] ?? 0));
		        $cems     = floatval(str_replace(',', '', $_POSTDATA[$key.'_cems'] ?? 0));
		        $adj      = floatval(str_replace(',', '', $_POSTDATA[$key.'_adj'] ?? 0));
		        $levy     = floatval(str_replace(',', '', $_POSTDATA[$key.'_levy'] ?? 0));
		        $inmeter  = floatval(str_replace(',', '', $_POSTDATA[$key.'_in_meter'] ?? 0));
		        $outmeter = floatval(str_replace(',', '', $_POSTDATA[$key.'_out_meter'] ?? 0));
		        $jackpot  = floatval(str_replace(',', '', $_POSTDATA[$key.'_jackpot'] ?? 0));
		        $clearanceggr		= floatval(str_replace(',', '', $_POSTDATA[$key.'_clearance'] ?? 0));
		        $clearancelevy  	= floatval(str_replace(',', '', $_POSTDATA[$key.'_clearance_levy'] ?? 0));
		
		        // Totals
		        $total_mach_lic += $machLic;
		        $total_mach_op  += $machOp;
		        $total_site_lic += $siteLic;
		        $total_site_op  += $siteOp;
		        $total_cash     += $cash;
		        $total_cems     += $cems + $clearanceggr;
		        $total_adj      += $adj;
		        $total_levy     += $levy + $clearancelevy;
		
		        $dsLine = [
		            'id'                 => $lineid,
		            'recordtype'         => "Remittances Declarations Lines",
		            'linkedid'           => $_REQUEST['hid'],
		            'linkedto'           => '_pb_remittancehead',
		            'details'            => $name,
		            'lic_1'         	 => $machLic,
		            'ops_1'         	 => $machOp,
		            'lic_2'         	 => $siteLic,
		            'ops_2'         	 => $siteOp,
		            'grossgambling1 '	 => $cash,
		            'grossgambling2'     => $cems,
		            'adjustments'        => $adj,
		            'inmeter'       	 => $inmeter,
		            'outmeter'      	 => $outmeter,
		            'jackpot'       	 => $jackpot,
		            'slno'          	 => $slno,
		            'levypayable'        => $levy,
		            'clearanceggr'       => $clearanceggr,
		            'clearancelevy'      => $clearancelevy,
		            'status'             => 'Active'
		        ];
		
		        updateRecord($dsLine, "_pb_gambling_declarartions_lines");
		
		    }
		
		    $slno++;
		}
	$l = 0;
	
	$maxIndex = 0;
	foreach ($_POSTDATA as $key => $val) {
	    if (preg_match('/^new_name_(\d+)$/', $key, $m)) {
	        $maxIndex = max($maxIndex, (int)$m[1]);
	    }
	}
	
	for ($i = 0; $i <= $maxIndex; $i++) {
	
	    if (!isset($_POSTDATA['new_wageringsystem_'.$i])) continue;
	
	    $wageringsystem = trim($_POSTDATA['new_wageringsystem_'.$i]);
	    if ($wageringsystem == '') continue;
	
	    $name = trim($_POSTDATA['new_name_'.$i] ?? '');
	
		    $machLic  = floatval($_POSTDATA['new_machlic_'.$i] ?? 0);
	        $machOp   = floatval($_POSTDATA['new_machop_'.$i] ?? 0);
	        $siteLic  = floatval($_POSTDATA['new_sitelic_'.$i] ?? 0);
	        $siteOp   = floatval($_POSTDATA['new_siteop_'.$i] ?? 0);
	        $cash     = floatval(str_replace(',', '', $_POSTDATA['new_cash_'.$i] ?? 0));
	        $cems     = floatval(str_replace(',', '', $_POSTDATA['new_cems_'.$i] ?? 0));
	        $adj      = floatval(str_replace(',', '', $_POSTDATA['new_adj_'.$i] ?? 0));
	        $levy     = floatval(str_replace(',', '', $_POSTDATA['new_levy_'.$i] ?? 0));
	        $inmeter  = floatval(str_replace(',', '', $_POSTDATA['new_in_meter_'.$i] ?? 0));
	        $outmeter = floatval(str_replace(',', '', $_POSTDATA['new_out_meter_'.$i] ?? 0));
	        $jackpot  = floatval(str_replace(',', '', $_POSTDATA['new_jackpot_'.$i] ?? 0));
	        $wageringsystem = trim($_POSTDATA['new_wageringsystem_' . $i] ?? '');
	        $clearanceggr     = floatval(str_replace(',', '', $_POSTDATA['new_clearance_'.$i] ?? 0));
	        $clearancelevy    = floatval(str_replace(',', '', $_POSTDATA['new_clearance_levy_'.$i] ?? 0));
	
	        $total_mach_lic += $machLic;
	        $total_mach_op  += $machOp;
	        $total_site_lic += $siteLic;
	        $total_site_op  += $siteOp;
	        $total_cash     += $cash;
	        $total_cems     += $cems + $clearanceggr;
	        $total_adj      += $adj;
	        $total_levy     += $levy + $clearancelevy;
	        
	        // printr($_POSTDATA);
	
	        $dsLine = [
	            'recordtype'         => "Remittances Declarations Lines",
	            'linkedid'           => $_REQUEST['hid'],
	            'linkedto'           => '_pb_remittancehead',
	            'details'            => $name,
	            'lic_1'              => $machLic,
	            'ops_1'              => $machOp,
	            'lic_2'              => $siteLic,
	            'ops_2'              => $siteOp,
	            'grossgambling1 '    => $cash,
	            'grossgambling2'     => $cems,
	            'adjustments'        => $adj,
	            'inmeter'       	 => $inmeter,  
	            'outmeter'      	 => $outmeter,  
	            'jackpot'   	     => $jackpot,  
	            'wageringsystem'	 => $wageringsystem,
	            'slno'               =>$l,
	            'levypayable'        =>$levy,
	            'clearanceggr'       =>$clearanceggr,
	            'clearancelevy'      =>$clearancelevy,
	            'status'             =>'Active'
	        ];
	        
	        insertRecord($dsLine, "_pb_gambling_declarartions_lines");    
	    
		    if (!empty($_REQUEST['hid'])) {
		        $dsRemit = [
		            'id'                 => $_REQUEST['hid'],
		            'levies_amount'      => $total_levy,
		            'declaration_status' => "Submitted"
		        ];
		        updateRecord($dsRemit, "_pb_remittancehead");
		    }
	
	    $l++;
	}
		

	    if($l > 0){
	    	 $_SESSION['postbackMsg']= "Declaration Submited Successfully";
		    fw_output("\n<script>o=parent.frames['listf'];o.location.reload();</script>\n","script");
	    }
	    
	    // $_SESSION['postbackMsg']= "Declaration Submited Successfully";
	    // fw_output("\n<script>o=parent.frames['listf'];o.location.reload();</script>\n","script");

		
	    $dsHeader = [
	        'recordtype' => "Remittances Declarations",
	        'license_no' => $licensee_val,
	        'industry'   => $industry,
	        'month'      => $month_val,
	        'signature'  => $_POSTDATA['signature'] ?? '',
	        'name'       => $_POSTDATA['sign_name'] ?? '',
	        'capacity'   => $_POSTDATA['sign_capacity'] ?? '',
	        'date'       => $_POSTDATA['sign_date'] ?? '',
	        'total_grossgambling_cash' => $total_cash,
	        'total_grossgambling_cems' => $total_cems,
	        'total_levypayable'        => $total_levy,
	        'checkbox'   => isset($_POSTDATA['declaration']) ? 1 : 0,
	        'status'     => 'Active',
	        'linkedid'   => $_REQUEST['hid'] ?? '',
	        'linkedto'   => "_pb_remittancehead",
	        'custrefno'  => $custrefno
	    ];
	
	    if ($existingId) {
	        $dsHeader['id'] = $existingId;
	        updateRecord($dsHeader, "_pb_gambling_declarartions");
	    } else {
	        insertRecord($dsHeader, "_pb_gambling_declarartions");
	        $lastinsertedid = $_SESSION['lastinsertedid'];
	    }
	
	    if (!empty($_REQUEST['hid'])) {
	        $dsRemit = [
	            'id'                 => $_REQUEST['hid'],
	            'levies_amount'      => $total_levy,
	            'declaration_status' => "Submitted"
	        ];
	        updateRecord($dsRemit, "_pb_remittancehead");
	    }
	    
	    $msg = "<div style='text-align:left;color:green;font-weight:bold;margin-left:0px;margin-bottom:10px'>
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
	
	        $existingLines[] = $row;
	
	    }
	}
    // Checkbox handling
    $checkbox = $hdr['checkbox'] ?? 0;
    $checkedAttr = ($checkbox == 1) ? "checked" : "";

    $imgeattachdata = getValueForPS("selrec att.encfilename from _pb_attachments att inner join _pb_setup setup on setup.id = att.linkedid and setup.status='Active' where att.subject='Declarations logo' ");

    // Start HTML
    $str = "<div id='printtable' class='container'>".formTagOpen("f1 onsubmit=\"return onFormSubmit();\"")."
    <h3 align='center' style='margin-top:50px;'><b>ROUTE OPERATOR MONTHLY DECLARATION</b></h3><br>".
    $str .= " <table border='0' style='border-collapse:collapse;font-size:14px;margin-left:5px; width:100%;'>
    		<tr>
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
            		<img style='margin-left:55%; max-width:80%; height:150px;' src='".APPFULLPATH."do.php?".pw_enc("pw=Fw_imageview.php&rq1=".$imgeattachdata)."'>
        		</td>
			</tr>
			</table><br>";

    // Table headers
	$str .= "<table id='declarationTable' border='1' 
	    style='border-collapse:collapse;border-color:#000;width:995px;margin:0 auto;font-size:14px;text-align:center;'>
		<div id='error_message' style='color:red;font-size:14px;margin-bottom:10px;margin-left:0px'></div>
		$msg
		
	    <tr style='background:#002060;color:#fff;'>
	        <th rowspan='2' style='padding:5px;'>Details</th>
	        <th rowspan='2' style='padding:5px;text-align:center;'>Wagering System</th>
	        <th colspan='2' style='padding:5px;text-align:center;'>Machines</th>
	        <th colspan='2' style='padding:5px;text-align:center;'>Sites</th>
	        <th rowspan='2' style='padding:5px;text-align:center;'>In meter</th>
	        <th rowspan='2' style='padding:5px;text-align:center;'>Out meter</th>
	        <th rowspan='2' style='padding:5px;text-align:center;'>Jackpots</th>
	        <th rowspan='2' style='padding:5px;text-align:center;'>Adjustments</th>
	        <th colspan='2' style='padding:5px;text-align:center;'>Gross Gambling Revenue</th>
	        <th rowspan='2' style='padding:5px;text-align:center'>Levy Payable</th>";
	
	if ($fieldreadonly != 'disabled') {
	    $str .= "<th rowspan='2' style='padding:5px;text-align:center;'>Action</th>";
	}
	
	$str .= "</tr>
	    <tr style='background:#002060;color:#fff;'>
	        <th style='padding:5px;text-align:center'>Licensed</th>
	        <th style='padding:5px;text-align:center'>Operational</th>
	        <th style='padding:5px;text-align:center'>Licensed</th>
	        <th style='padding:5px;text-align:center'>Operational</th>
	        <th style='padding:5px;text-align:center'>Cash</th>
	        <th style='padding:5px;text-align:center'>System</th>
	    </tr>";

	$ki = 0;
	if (!empty($existingLines)) {
	    foreach ($existingLines as $line) {
	        $keyPrefix = "line{$ki}";
	        $lineIdEnc = pw_enc($line['id'] ?? '');
	        $name = $line['details'] ?? '';
	        $machLic = $line['lic_1'] ?? '';
	        $machOp  = $line['ops_1'] ?? '';
	        $siteLic = $line['lic_2'] ?? '';
	        $siteOp  = $line['ops_2'] ?? '';
	        $existingCash = $line['grossgambling1'] ?? '';
	        $existingCems = $line['grossgambling2'] ?? '';
	        $existingclearance += $line['clearanceggr'];
	        $existingclearanceLevy += $line['clearancelevy'];
	        $existingAdj  = $line['adjustments'] ?? 0;
	        $existingLevy = $line['levypayable'] ?? '';
	        $existing_jackpot = $line['jackpot'] ?? 0;
	        $existing_in_meter = $line['inmeter'] ?? 0;
	        $existing_out_meter = $line['outmeter'] ?? 0;
	        
	        $existingCemsDisplay = ($existingCems == 0 || $existingCems == '0.00') ? '' : $existingCems;
			// $sitetype = sql2Combo("selrec DISTINCT details, details FROM _pb_gambling_declarartions_lines WHERE linkedto = '_pb_remittancehead' AND status = 'Active' 
			// 				      AND linkedid = '".$_REQUEST['hid']."' ORDER BY details", "details", $name, "style='width:100px!important;'");
	        // Buttons
	        if ($fieldreadonly != 'disabled') {
	            if ($ki == 0) {
	                $buttons = '<button type="button" style="background-color: lightgreen; border:1px solid #008000; padding:4px 10px; border-radius:4px;" class="addRow">+</button>';
	            } else {
	                $buttons = '<button type="button" style="background-color: lightgreen; border:1px solid #008000; padding:4px 10px; border-radius:4px;" class="addRow">+</button>
	                            <button type="button" style="background-color: red; border:1px solid #008000; padding:4px 10px; border-radius:4px;" class="removeRow">-</button>';
	            }
	        } else {
	            $buttons = '';
	        }
	        
	        $wageringsystem = $line['wageringsystem'] ?? '';
			$name = html_entity_decode($name,ENT_QUOTES);

	        $str .= "
	        <input type='hidden' id='line_id_exist{$ki}' name='line_id_exist{$ki}' value='{$lineIdEnc}' />
	        <input type='hidden' id='old_line_id_{$ki}' name='old_line_id_{$ki}' value='{$lineIdEnc}' />
	        <tr id='row_{$ki}'>
	            <td style='display:none;'>
	                <input type='hidden' id='line_id_{$ki}' name='line_id_{$ki}' value='{$lineIdEnc}' />
	            </td>

			<td style='padding:5px;text-align:left;'>
			
			    <select 
			        name='{$keyPrefix}_dropdown'
			        id='{$keyPrefix}_dropdown'
			        style='width:100px!important;font-size:12px' $disabled
			        onchange=\"document.getElementById('{$keyPrefix}_name').value=this.value;\">
			
			        <option value=\"0 - 5 LPM's\" ".($name == "0 - 5 LPM's" ? "selected" : "").">
			          0 - 5 LPM's
			        </option>
			
			        <option value=\"6 - 20 LPM's\" ".($name == "6 - 20 LPM's" ? "selected" : "").">
			            6 - 20 LPM's
			        </option>
			
			        <option value=\"40 LPM's\" ".($name == "40 LPM's" ? "selected" : "").">
			            40 LPM's
			        </option>
			
			    </select>
				
			    <input type='hidden'
			        name='{$keyPrefix}_name'
			        id='{$keyPrefix}_name'
			        value='".htmlspecialchars($name, ENT_QUOTES)."' />
			</td>
			
			<td style='font-size:12px;padding:3px;text-align:left;width:130px; min-width:130px; max-width:130px;'>
			    <span>{$wageringsystem}</span>
			    <input type='hidden' name='{$keyPrefix}_wageringsystem' id='{$keyPrefix}_wageringsystem' value='".$wageringsystem."' />
			</td>
			
			<td>
			    <input type='text' class='txt sum-mach-lic'
			        name='new_{$keyPrefix}_mach_lic_display'
			        id='new_{$keyPrefix}_mach_lic_display'
			        style='width:80px;max-width:80px;min-width:80px;border:transparent;text-align:right;'
			        value='".number_format($routelicenced['casino_machines'])."'
			        oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();\"
			        onblur=\"validateOps('$keyPrefix');\"
			        disabled/>
			
			    <input type='hidden' name='{$keyPrefix}_mach_lic' id='{$keyPrefix}_mach_lic'
			        value='".$routelicenced['casino_machines']."' />
			</td>
			
			<td>
			$madaretary
			    <input type='text' class='txt sum-mach-op'
			        name='new_{$keyPrefix}_mach_op_display'
			        id='new_{$keyPrefix}_mach_op_display'
			        style='width:78px; min-width:78px; max-width:78px;$inputStyle text-align:right;'
			        value='".number_format($machOp)."'
			        oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();document.getElementById('{$keyPrefix}_mach_op').value=this.value;\"
			        onblur=\"validateOps('$keyPrefix');\"
			        $disabled/>
			
			    <input type='hidden' name='{$keyPrefix}_mach_op' id='{$keyPrefix}_mach_op'
			        value='{$machOp}' />
			</td>
			
			<td>
			    <input type='text' class='txt sum-site-lic'
			        name='new_{$keyPrefix}_site_lic_display'
			        id='new_{$keyPrefix}_site_lic_display'
			        style='width:80px;max-width:80px;min-width:80px;border:transparent;text-align:right;'
			        value='".number_format($routelicenced['casino_tables'])."'
			        oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();\"
			        onblur=\"validateOps('$keyPrefix');\"
			        disabled/>
			
			    <input type='hidden' name='{$keyPrefix}_site_lic' id='{$keyPrefix}_site_lic'
			        value='".$routelicenced['casino_tables']."' />
			</td>
			
			<td>
			$madaretary
			    <input type='text' class='txt sum-site-op'
			        name='new_{$keyPrefix}_site_op_display'
			        id='new_{$keyPrefix}_site_op_display'
			        style='width:78px; min-width:78px; max-width:78px;$inputStyle text-align:right;'
			        value='".number_format($siteOp)."'
			        oninput=\"this.value=this.value.replace(/[^0-9]/g,'');document.getElementById('{$keyPrefix}_site_op').value=this.value;recalcTotals();\"
			        onblur=\"validateOps('$keyPrefix');\"
			        $disabled/>
			
			    <input type='hidden' name='{$keyPrefix}_site_op' id='{$keyPrefix}_site_op'
			        value='{$siteOp}' />
			</td>
			
			<td>
			$madaretary1
			    <input type='text' class='txt sum-in'
			        name='new_{$keyPrefix}_in_meter_display'
			        id='new_{$keyPrefix}_in_meter_display'
			        style='width:78px; min-width:78px; max-width:78px;margin: 0px 0px 0px 10px;$inputStyle text-align:right;'
			        value='".number_format($existing_in_meter, 2)."'
			        oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');recalcTotals();document.getElementById('{$keyPrefix}_in_meter').value=this.value;calculateCEMSupdate('{$keyPrefix}');\"
			        $disabled/>
			
			    <input type='hidden' name='{$keyPrefix}_in_meter' id='{$keyPrefix}_in_meter'
			        value='{$existing_in_meter}' />
			</td>
			
			<td>
			$madaretary1
			    <input type='text' class='txt sum-out'
			        name='new_{$keyPrefix}_out_meter_display'
			        id='new_{$keyPrefix}_out_meter_display'
			        style='width:78px; min-width:78px; max-width:78px;margin: 0px 0px 0px 10px;$inputStyle text-align:right;'
			        value='".number_format($existing_out_meter, 2)."'
			        oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');recalcTotals();document.getElementById('{$keyPrefix}_out_meter').value=this.value;calculateCEMSupdate('{$keyPrefix}');\"
			        $disabled/>
			
			    <input type='hidden' name='{$keyPrefix}_out_meter' id='{$keyPrefix}_out_meter'
			        value='{$existing_out_meter}' />
			</td>
			
			<td>
			$madaretary1
			    <input type='text' class='txt sum-jackpot'
			        name='new_{$keyPrefix}_jackpot_display'
			        id='new_{$keyPrefix}_jackpot_display'
			        style='width:78px; min-width:78px; max-width:78px;margin: 0px 0px 0px 10px;$inputStyle text-align:right;'
			        value='".number_format($existing_jackpot, 2)."'
			        oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');recalcTotals();document.getElementById('{$keyPrefix}_jackpot').value=this.value;calculateCEMSupdate('{$keyPrefix}');\"
			        $disabled/>
			
			    <input type='hidden' name='{$keyPrefix}_jackpot' id='{$keyPrefix}_jackpot'
			        value='{$existing_jackpot}' />
			</td>
			
			<td>
			    <input type='text' class='txt sum-adj'
			        name='new_{$keyPrefix}_adj_display'
			        id='new_{$keyPrefix}_adj_display'
			        style='width:80px;max-width:80px;min-width:80px;$inputStyle1 text-align:right;'
			        value='{$existingAdj}'
			        oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');document.getElementById('{$keyPrefix}_adj').value=this.value;recalcTotals();\"
			        $fieldreadonly/>
			
			    <input type='hidden' name='{$keyPrefix}_adj' id='{$keyPrefix}_adj'
			        value='{$existingAdj}' />
			</td>
			
			<td>
			    <input type='text' class='txt sum-cash'
			        name='new_{$keyPrefix}_cash_display'
			        id='new_{$keyPrefix}_cash_display'
			        style='width:80px;max-width:80px;min-width:80px;$inputStyle1 text-align:right;'
			        value='".number_format($existingCash, 2)."'
			        oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');document.getElementById('{$keyPrefix}_cash').value=this.value;recalcTotals();\"
			        $fieldreadonly/>
			
			    <input type='hidden' name='{$keyPrefix}_cash' id='{$keyPrefix}_cash'
			        value='{$existingCash}' />
			</td>
			
			<td>
			    <input type='text' class='txt sum-cems'
			        name='new_{$keyPrefix}_cems_display'
			        id='new_{$keyPrefix}_cems_display'
			        style='width:80px;max-width:80px;min-width:80px;border:transparent;text-align:right;'
			        value='".number_format($existingCemsDisplay, 2)."'
			        readonly $disabled/>
			
			    <input type='hidden' name='{$keyPrefix}_cems' id='{$keyPrefix}_cems'
			        value='{$existingCemsDisplay}' />
			</td>
			
			<td>
			    <input type='text' class='txt sum-levy'
			        name='new_{$keyPrefix}_levy_display'
			        id='new_{$keyPrefix}_levy_display'
			        style='width:80px;max-width:80px;min-width:80px;border:transparent;text-align:right;'
			        value='".number_format($existingLevy, 2)."'
			        readonly $disabled/>
			
			    <input type='hidden' name='{$keyPrefix}_levy' id='{$keyPrefix}_levy'
			        value='{$existingLevy}' />
			</td>
           			
			<td style='padding:5px;'>
                {$buttons} 
            </td>
			
	         </tr>";
				            	
	        $ki++;
	    }
	    
	  $str .="<tr style='color:#000;'>
					    <td style='padding:6px;text-align:left;font-size:13px'>Clearance</td>
					    <td colspan='10'></td>	
							<td style='border-top:1px solid black;text-align:right'>
							
							    <input type='text'
							        name='new_{$keyPrefix}_clearance_display'
							        id='new_{$keyPrefix}_clearance_display'
							        class='txt sum-cems'
							        value='".number_format($existingclearance ?? 0, 2)."'
							        style='width:80px; min-width:80px; max-width:80px;$inputStyle1 text-align:right;margin-right:0px'
							        oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
							                 document.getElementById('{$keyPrefix}_clearance').value=this.value;
							                 calculateUnclaimedLevyupdated(this);
							                 recalcTotals();\"
							        onblur=\"if(this.value){
							            this.value=parseFloat(this.value.replace(/,/g,''))
							            .toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
							            document.getElementById('{$keyPrefix}_clearance').value=this.value.replace(/,/g,'');
							        }\"
							        $fieldreadonly/>
							
							    <input type='hidden'
							        name='{$keyPrefix}_clearance'
							        id='{$keyPrefix}_clearance'
							        value='".($existingclearance ?? 0)."' />
							
							</td>
							
							<td style='text-align:right'>
							
							    <input type='text'
							        name='new_{$keyPrefix}_clearance_levy_display'
							        id='new_{$keyPrefix}_clearance_levy_display'
							        class='txt sum-levy'
							        value='".number_format($existingclearanceLevy ?? 0, 2)."'
							        style='width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;margin-right:0px'
							        readonly
							        $disabled/>
							
							    <input type='hidden'
							        name='{$keyPrefix}_clearance_levy'
							        id='{$keyPrefix}_clearance_levy'
							        value='".($existingclearanceLevy ?? 0)."' />
							
							</td>
						</tr>
					    <td style='padding:5px;width:100px;display:none'>{$buttons}</td>
					</tr>

	        </tr>";
	}  else {
	    // Empty state row
	    $addButton = ($disabled != 'disabled') 
	        ? '<button type="button" style="background-color: lightgreen; border:1px solid #008000; padding:4px 10px; border-radius:4px;" class="addRow">+</button>'
	        : '';
$index = 0;

foreach ($wageringsystem_arr as $system) {
    $system = trim($system);

    $wageringsystem = $system;

    if ($tradingname_val) {
        $nameDisplayName = $tradingname_val;
    } else {
        $nameDisplayName = '';
    }

    $str .= "
    <tr id='row_{$index}'>

		<td style='padding:5px;text-align:left;'>
		    <select class='txt' name='new_name_{$index}' id='new_name_{$index}'
		        style='width:100px;min-width:100px;max-width:100px;' $disabled>
		        
		        <option value=\"0 - 5 LPM's\" ".($nameDisplayName == "0 - 5 LPM's" ? 'selected' : '').">
		            0 - 5 LPM's
		        </option>
		        <option value=\"6 - 20 LPM's\" ".($nameDisplayName == "6 - 20 LPM's" ? 'selected' : '').">
		            6 - 20 LPM's
		        </option>
		        <option value=\"40 LPM's\" ".($nameDisplayName == "40 LPM's" ? 'selected' : '').">
		            40 LPM's
		        </option>
		        
		    </select>
		</td>
        
        <td style='font-size:12px;padding:5px;text-align:left;width:150px; min-width:150px; max-width:150px;'>
            ".$wageringsystem."
            <input type='hidden' name='new_wageringsystem_{$index}' value='".$wageringsystem."' />
        </td>

		<td>
		    <input type='text' class='txt sum-mach-lic' name='new_machlic_{$index}_display' id='new_machlic_{$index}_display' value='".$routelicenced['casino_machines']."' style='width:80px;text-align:right;border:transparent;'
		        disabled />
		
		    <input type='hidden' name='new_machlic_{$index}' id='new_machlic_{$index}' value='".$routelicenced['casino_machines']."' />
		</td>

        <td>
        $madaretary
        <input type='text' class='txt sum-mach-op' name='new_machop_{$index}' id='new_machop_{$index}'
            style='width:78px; min-width:78px; max-width:78px;$inputStyle text-align:right;' value='0'
            oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();\" 
            onblur=\"validateLics('{$index}'); if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US');\" $disabled/></td>

		<td>
		    <input type='text' class='txt sum-site-lic' name='new_sitelic_{$index}_display' id='new_sitelic_{$index}_display'
		        value='".$routelicenced['casino_tables']."' style='width:80px;text-align:right;border:transparent;'
		        disabled />
		
		    <input type='hidden' name='new_sitelic_{$index}' id='new_sitelic_{$index}' value='".$routelicenced['casino_tables']." ?? 0' />
		</td>

        <td>
        $madaretary
        <input type='text' class='txt sum-site-op' name='new_siteop_{$index}' id='new_siteop_{$index}'
            style='width:78px; min-width:78px; max-width:78px;$inputStyle text-align:right;' value='0'
            oninput=\"this.value=this.value.replace(/[^0-9]/g,'').toLocaleString('en-US');recalcTotals();\" 
            onblur=\"validateLics('{$index}'); if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US');\" $disabled/></td>

        <td>
        $madaretary1
        <input type='text' class='txt sum-in' name='new_in_meter_{$index}' id='new_in_meter_{$index}'
            style='width:78px; min-width:78px; max-width:78px;margin: 0px 0px 0px 10px;$inputStyle text-align:right;' value='0.00'
            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'').toLocaleString('en-US');recalcTotals();calculateCEMS($index);\"
            onblur=\"if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});recalcTotals();\" $disabled/></td>

        <td>
        $madaretary1
        <input type='text' class='txt sum-out' name='new_out_meter_{$index}' id='new_out_meter_{$index}'
            style='width:78px; min-width:78px; max-width:78px;margin: 0px 0px 0px 10px;$inputStyle text-align:right;' value='0.00'
            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'').toLocaleString('en-US');recalcTotals();calculateCEMS($index);\"
            onblur=\"if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});recalcTotals();\" $disabled/></td>
            
        <td>
        $madaretary1
        <input type='text' class='txt sum-jackpot' name='new_jackpot_{$index}' id='new_jackpot_{$index}'
	        style='width:78px; min-width:78px; max-width:78px;margin: 0px 0px 0px 10px;$inputStyle text-align:right;' value='0.00'
	        oninput=\"this.value=this.value.replace(/[^0-9.]/g,'').toLocaleString('en-US');recalcTotals();calculateCEMS($index);\"
	        onblur=\"if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});recalcTotals();\" $disabled/></td>

        <td><input type='text' class='txt sum-adj' name='new_adj_{$index}' id='new_adj_{$index}'
            style='width:80px; min-width:80px; max-width:80px;$inputStyle1 text-align:right;' value='0.00'
            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');recalcTotals();\" $fieldreadonly/></td>
            
        <td><input type='text' class='txt sum-cash' name='new_cash_{$index}' id='new_cash_{$index}'
            style='width:80px; min-width:80px; max-width:80px;$inputStyle1 text-align:right;' value='0.00'
            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'').toLocaleString('en-US');recalcTotals();\"
            onblur=\"if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});recalcTotals();\" $fieldreadonly/></td>

        <td><input type='text' class='txt sum-cems' name='new_cems_{$index}' id='new_cems_{$index}'
            style='width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;' value='0.00'
            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'').toLocaleString('en-US');recalcTotals();\"
            onblur=\"if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});recalcTotals();\" readonly/></td>

        <td><input type='text' class='txt sum-levy' name='new_levy_{$index}' id='new_levy_{$index}'
            style='width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;' value='0.00'
            readonly $disabled/></td>";
            
                
	    if ($disabled != 'disabled') {
	        $str .= "<td style='padding:5px;width:0px'>{$addButton}</td>";
	    }
    $str .= "</tr>";


    $index++;
}
	    $str .="<tr style='color:#000;'>
			    <td style='padding:6px;text-align:left;font-size:13px'>Clearance</td>
			    <td colspan='10' ></td>
			    <td style='border-top:1px solid black;text-align:right'>";
	        if ($fieldreadonly != 'disabled')  {
			    $str .= "
		        <input type='text'
				    name='new_clearance_0'
				    id='new_clearance_0'
				    class='txt sum-cems' value='0.00'
				    style='width:80px; min-width:80px; max-width:80px;$inputStyle1 text-align:right;margin-right:0px'
				    oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
				             calculateUnclaimedLevy(this);
				             recalcTotals();\"
				    onblur=\"if(this.value){
				        this.value=parseFloat(this.value.replace(/,/g,''))
				        .toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
				    }\"
				/>";
			}
			
			$str .= "
			    </td>
			    <td style='text-align:right'>
	       			<input type='text'
					    name='new_clearance_levy_0'
					    id='new_clearance_levy_0'
					    class='txt sum-levy'
					    value='0.00'
					    style='width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;margin-right:0px'
					    readonly
					/>
			    </td>
			</tr>
	        <td style='padding:5px;display:none'>
	            {$addButton}
	        </td>
	    </tr>";
	}

	// $str .= "
	// <tr 
	// style='color:#000;'>
	//     <td style='padding:6px;text-align:left;font-size:13px'>Clearance</td>
	//     <td colspan='7'></td>";
	//     if ($disabled != 'disabled') {
	// 	$str .="<td>
	//     ".fw_input('clearance', "type='text' class='txt' style='width:80px;max-width:80px;min-width:80px;border:transparent;text-align:right;")."
	//     </td>";
	//     }
	// $str .="<td style='display:none;' colspan='2'></td>";
	// if ($disabled != 'disabled') {
	// $str .="<td style='text-align:right;padding:6px;'></td>";
	// 	}
	// $str .="</tr>";
	


	$totalCashDisplay = ($data1['total_grossgambling_cash'] ?? 0) == 0 ? '' : number_format($data1['total_grossgambling_cash'], 2);
	$totalCemsDisplay = ($data1['total_grossgambling_cems'] ?? 0) == 0 ? '' : number_format($data1['total_grossgambling_cems'], 2);
	$totalLevyDisplay = ($data1['total_levypayable'] ?? 0) == 0 ? '' : number_format($data1['total_levypayable'], 2);

	$existingCashtotal = 0;
	$machLictotal = 0;
	$machOptotal = 0;
	$siteLictotal = 0;
	$siteOptotal = 0;

	foreach ($existingLines as $line) {
	    $machLic = $line['lic_1'] ?? '';
	    $machOp  = $line['ops_1'] ?? '';
	    $siteLic = $line['lic_2'] ?? '';
	    $siteOp  = $line['ops_2'] ?? '';
	    $existingCash = $line['grossgambling1'] ?? 0;
	    $inmeter = $line['inmeter'] ?? 0;
	    $outmeter = $line['outmeter'] ?? 0;
	    $jackpot = $line['jackpot'] ?? 0;
	    $adjustments = $line['adjustments'] ?? 0;
	
	    $existingCashtotal += (float)$existingCash;
	    $machLictotal += (float)$machLic;
	    $machOptotal += (float)$machOp;
	    $siteLictotal += (float)$siteLic;
	    $siteOptotal += (float)$siteOp;
	    $totaladj += (float)$adjustments;
	    $totalinmeter += (float)$inmeter;
	    $totaloutmeter += (float)$outmeter;
	    $totaljackpot += (float)$jackpot;
	}

	$str .= "<tr style='font-weight:bold;'>
	    <td style='padding:5px;text-align:left;'><b>TOTAL</b></td>
	    <td></td>
	    <td id='total_mach_lic' style='text-align:right;padding:3px;'>".number_format($machLictotal)."</td>
	    <td id='total_mach_op' style='text-align:right;padding:3px;'>".number_format($machOptotal)."</td>
	    <td id='total_site_lic' style='text-align:right;padding:3px;'>".number_format($siteLictotal)."</td>
	    <td id='total_site_op' style='text-align:right;padding:3px;'>".number_format($siteOptotal)."</td>
	    <td id='total_inmeter' style='text-align:right;padding:3px;'>".number_format($totalinmeter, 2)."</td>
	    <td id='total_outmeter' style='text-align:right;padding:3px;'>".number_format($totaloutmeter, 2)."</td>
	    <td id='total_jackpot' style='text-align:right;padding:3px;'>".number_format($totaljackpot, 2)."</td>
	    <td id='total_adj' style='text-align:right;padding:3px;'>".number_format($totaladj, 2)."</td>
	    <td id='total_cash' style='text-align:right;padding:3px;'>".number_format($existingCashtotal, 2)."</td>
	    <td id='total_cems' style='text-align:right;padding:3px;'>{$totalCemsDisplay}</td>
	    <td id='total_levy' style='text-align:right;padding:3px;'>{$totalLevyDisplay}</td>
	</tr>
	</table>
	</div><br>";


	// After the main declaration table
	$str .= "
		<div style='width:900px;margin:0 auto;font-size:13px;'>
		</div>
		
		<br>
		<div id='errorMsg' style='width:900px;margin:0 9%;font-size:14px;color:red;text-align:left;display:none;'></div>
		<div style='width:900px;margin:0 9%;font-size:14px;line-height:1.6;'>
		    <label style='display:flex;align-items:flex-start;gap:8px;cursor:pointer;'>
		        
		        <input type='checkbox'
		            name='new_declaration_display'
		            id='new_declaration_display'
		            value='1'
		            style='margin-top:4px;'
		            $checkedAttr $disabled>
		
		        <input type='hidden'
		            name='declaration'
		            id='declaration'
		            value='1'>
		
		        <span>I declare that the particulars in this return are true and correct and agree to the approved systems and approvals in place by MER.</span>
		    </label>
		</div>
		
		<br>
		
		<table border=0 style='width:900px;margin:0 8%;font-size:14px;'>
		    
		    <tr>
		        <td style='padding:5px;'>
		            <b>NAME:</b><br>
		
		            <!-- DISPLAY -->
		            <input type='text'
		                name='new_sign_name_display'
		                id='new_sign_name_display'
		                class='txt'
		                style='border:1px solid #000;'
		                value='".$value."'
		                readonly $disabled>
		
		            <input type='hidden'
		                name='sign_name'
		                id='sign_name'
		                value='".$value."'>
		        </td>
		    </tr>
		
		    <tr>
		        <td style='padding:5px;'>
		            <b>CAPACITY:</b><br>
		
					<input type='text'
					    name='new_sign_capacity_display'
					    id='new_sign_capacity_display'
					    class='txt'
					    oninput=\"document.getElementById('sign_capacity').value=this.value;\"
					    style='border:1px solid #000;'
					    value='".($data1['capacity'] ?? "")."'
					    $disabled>
					
					<input type='hidden'
					    name='sign_capacity'
					    id='sign_capacity'
					    value='".($data1['capacity'] ?? "")."'>
		        </td>
		    </tr>
		
		    <tr>
		        <td colspan=3 style='padding:5px;'>
		            <b>DATE:</b><br>
		
		            <!-- DISPLAY -->
		            <input type='date'
		                name='new_sign_date_display'
		                id='new_sign_date_display'
		                class='txt'
		                style='border:1px solid #000;'
		                max='" . date('Y-m-d') . "'
		                value='".($data['date'] ?? date('Y-m-d'))."'
		                $disabled>
		
		            <input type='hidden'
		                name='sign_date'
		                id='sign_date'
		                value='".($data['date'] ?? date('Y-m-d'))."'>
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
    
    const levyPercent = $levysdata;
	function calculateCEMS(index) {
	
	    let inMeter = parseFloat(
	        document.getElementById('new_in_meter_' + index)?.value.replace(/,/g, '')
	    ) || 0;
	
	    let outMeter = parseFloat(
	        document.getElementById('new_out_meter_' + index)?.value.replace(/,/g, '')
	    ) || 0;
	
	    let jackpot = parseFloat(
	        document.getElementById('new_jackpot_' + index)?.value.replace(/,/g, '')
	    ) || 0;
	
	    let cems = inMeter - outMeter - jackpot;
	
	    let cemsField = document.getElementById('new_cems_' + index);
	    if (cemsField) {
	        cemsField.value = cems.toLocaleString('en-US', {
	            minimumFractionDigits: 2,
	            maximumFractionDigits: 2
	        });
	    }
	
	    let levy = cems * (levyPercent / 100);
	
	    let levyField = document.getElementById('new_levy_' + index);
	    if (levyField) {
	        levyField.value = levy.toLocaleString('en-US', {
	            minimumFractionDigits: 2,
	            maximumFractionDigits: 2
	        });
	    }
	}
    
    
function calculateCEMSupdate(index) {

    let inMeter = parseFloat(
        document.getElementById('new_' + index + '_in_meter_display')?.value.replace(/,/g, '')
    ) || 0;

    let outMeter = parseFloat(
        document.getElementById('new_' + index + '_out_meter_display')?.value.replace(/,/g, '')
    ) || 0;

    let jackpot = parseFloat(
        document.getElementById('new_' + index + '_jackpot_display')?.value.replace(/,/g, '')
    ) || 0;

    let cems = inMeter - outMeter - jackpot;

    let cemsField = document.getElementById('new_' + index + '_cems_display');
    if (cemsField) {
        cemsField.value = cems.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        // DEBUG
        // alert(cemsField.value);
    }

    let cemsHidden = document.getElementById(index + '_cems');
    if (cemsHidden) {
        cemsHidden.value = cems.toFixed(2);
    }

    let levy = cems * (levyPercent / 100);

    let levyField = document.getElementById('new_' + index + '_levy_display');
    if (levyField) {
        levyField.value = levy.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    let levyHidden = document.getElementById(index + '_levy');
    if (levyHidden) {
        levyHidden.value = levy.toFixed(2);
    }
}
	
	function calculateUnclaimedLevy(input) {
	
	    if (!input || !input.id) return;
	
	    let clearance = parseFloat(
	        input.value.replace(/,/g, '')
	    ) || 0;
	
	    let levy = (clearance * 10) / 100;
	
	    let levyField = null;
	
	    // CASE 1: existing rows → line0_unclaimed → line0_unclaimed_levy
	    if (input.id.includes('_clearance')) {
	        levyField = document.getElementById(input.id.replace('_clearance', '_clearance_levy'));
	    }
	
	    // CASE 2: new rows → new_unclaimed_0 → unclaimed_levy_0
	    if (!levyField && input.id.startsWith('new_clearance_')) {
	        let idx = input.id.split('_').pop();
	        levyField = document.getElementById('clearance_levy_' + idx);
	    }
	
	    if (levyField) {
	        levyField.value = levy.toLocaleString('en-US', {
	            minimumFractionDigits: 2,
	            maximumFractionDigits: 2
	        });
	    }
	}
	
	function calculateUnclaimedLevyupdated(input) {

	    if (!input || !input.id) return;
	
	    let clearance = parseFloat(
	        input.value.replace(/,/g, '')
	    ) || 0;
	
	    let levy = (clearance * 10) / 100;
	
	    let levyDisplay = null;
	    let levyHidden = null;
	
	    if (input.id.startsWith('new_') && input.id.endsWith('_clearance_display')) {
	
	        let base = input.id
	            .replace('new_', '')
	            .replace('_clearance_display', '');
	
	        // DISPLAY FIELD
	        levyDisplay = document.getElementById('new_' + base + '_clearance_levy_display');
	
	        // HIDDEN FIELD
	        levyHidden = document.getElementById(base + '_clearance_levy');
	    }
	
	    else if (input.id.includes('_clearance')) {
	
	        levyDisplay = document.getElementById(input.id.replace('_clearance', '_clearance_levy'));
	        levyHidden  = document.getElementById(input.id.replace('_clearance', '_clearance_levy'));
	    }
	
	    if (levyDisplay) {
	        levyDisplay.value = levy.toLocaleString('en-US', {
	            minimumFractionDigits: 2,
	            maximumFractionDigits: 2
	        });
	    }
	
	    if (levyHidden) {
	        levyHidden.value = levy.toFixed(2);
	    }
	}
	
	function recalcTotals() {
	
	    let machLicTotal = 0, machOpTotal = 0, siteLicTotal = 0, siteOpTotal = 0;
	    let cashTotal = 0, cemsTotal = 0, adjTotal = 0, levyTotal = 0;
	
	    let inmeterTotal = 0, outmeterTotal = 0, jackpotTotal = 0;
	
	    document.querySelectorAll('.sum-mach-lic').forEach(el => {
	        machLicTotal += parseFloat(el.value.replace(/,/g,'')) || 0;
	    });
	
	    document.querySelectorAll('.sum-mach-op').forEach(el => {
	        machOpTotal += parseFloat(el.value.replace(/,/g,'')) || 0;
	    });
	
	    document.querySelectorAll('.sum-site-lic').forEach(el => {
	        siteLicTotal += parseFloat(el.value.replace(/,/g,'')) || 0;
	    });
	
	    document.querySelectorAll('.sum-site-op').forEach(el => {
	        siteOpTotal += parseFloat(el.value.replace(/,/g,'')) || 0;
	    });
	
	    document.querySelectorAll('.sum-in').forEach(el => {
	        inmeterTotal += parseFloat(el.value.replace(/,/g,'')) || 0;
	    });
	
	    document.querySelectorAll('.sum-out').forEach(el => {
	        outmeterTotal += parseFloat(el.value.replace(/,/g,'')) || 0;
	    });
	
	    document.querySelectorAll('.sum-jackpot').forEach(el => {
	        jackpotTotal += parseFloat(el.value.replace(/,/g,'')) || 0;
	    });
	
	    document.querySelectorAll('.sum-cash').forEach(el => {
	        cashTotal += parseFloat(el.value.replace(/,/g,'')) || 0;
	    });
	
	    document.querySelectorAll('.sum-cems').forEach(el => {
	        cemsTotal += parseFloat(el.value.replace(/,/g,'')) || 0;
	    });
	
	    document.querySelectorAll('.sum-adj').forEach(el => {
	        adjTotal += parseFloat(el.value.replace(/,/g,'')) || 0;
	    });
	
	    document.querySelectorAll('.sum-levy').forEach(el => {
	        levyTotal += parseFloat(el.value.replace(/,/g,'')) || 0;
	    });
	
	    document.getElementById('total_mach_lic').textContent = machLicTotal.toLocaleString('en-US');
	    document.getElementById('total_mach_op').textContent = machOpTotal.toLocaleString('en-US');
	    document.getElementById('total_site_lic').textContent = siteLicTotal.toLocaleString('en-US');
	    document.getElementById('total_site_op').textContent = siteOpTotal.toLocaleString('en-US');
	
	    document.getElementById('total_inmeter').textContent = inmeterTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
	    document.getElementById('total_outmeter').textContent = outmeterTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
	    document.getElementById('total_jackpot').textContent = jackpotTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
	
	    document.getElementById('total_cash').textContent = cashTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
	    document.getElementById('total_cems').textContent = cemsTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
	    document.getElementById('total_adj').textContent = adjTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
	    document.getElementById('total_levy').textContent = levyTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
	}
	// Add/Remove dynamic rows
	const isolicencedmach =".$routelicenced['casino_machines']." ?? 0;
	const isolicencedtable =".$routelicenced['casino_tables']." ?? 0;
	document.addEventListener('DOMContentLoaded',function(){
			    const table = document.getElementById('declarationTable');
			    let rowCounter = document.querySelectorAll('[name^=\"new_name_\"]').length - 1;
			    let existingid = document.querySelectorAll('[name^=\"line_id_exist\"]').length;
			    table.addEventListener('click',function(e){
			        if(e.target.classList.contains('addRow')){
			            let row = e.target.closest('tr');
			            rowCounter++;
                        
						let wsValue = '';
						
						let hiddenWs = row.querySelector('input[name^=\"new_wageringsystem_\"]');
						
						if (hiddenWs) {
						
						    wsValue = hiddenWs.value;
						
						} else {
						
						    wsValue = row.cells[2].innerText.replace(/\s+/g, ' ').trim();
						}
						
												                  
						let newRow = document.createElement('tr');
			            newRow.innerHTML = '<td style=\"padding:5px;text-align:left;\">\
											    <select class=\"txt\" \
											        name=\"new_name_' + rowCounter + '\" \
											        id=\"new_name_' + rowCounter + '\" \
											        style=\"width:100px;min-width:100px;max-width:100px;box-shadow: inset 0 0 3px #B2BEB5;\">\
											        <option value=\"0 - 5 LPM\'s\">0 - 5 LPM\'s</option>\
											        <option value=\"6 - 20 LPM\'s\">6 - 20 LPM\'s</option>\
											        <option value=\"40 LPM\'s\">40 LPM\'s</option>\
											        \
											    </select>\
											</td>\
							<td style=\"padding:5px;text-align:left;font-size:12px;\">\
							    ' + wsValue + '\
							    <input type=\"hidden\" name=\"new_wageringsystem_' + rowCounter + '\" value=\"' + wsValue + '\">\
							</td>\
							<td>\
							    <input type=\"text\" class=\"txt sum-mach-lic\" style=\"width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;\" \
							        name=\"new_machlic_' + rowCounter + '\" id=\"new_machlic_' + rowCounter + '\" value='+ isolicencedmach +' \
							        oninput=\"this.value=this.value.replace(/[^0-9]/g,\\'\\');recalcTotals();\" \
							        onblur=\"validateLics('+ rowCounter +')\">\
							</td>\
							<td>$madaretary\
							    <input type=\"text\" class=\"txt sum-mach-op\" style=\"width:78px; min-width:78px; max-width:78px;box-shadow: inset 0 0 3px #B2BEB5;text-align:right;\" \
							        name=\"new_machop_' + rowCounter + '\" id=\"new_machop_' + rowCounter + '\" value=\"0\" \
							        oninput=\"this.value=this.value.replace(/[^0-9]/g,\\'\\');recalcTotals();\" \
							        onblur=\"validateLics('+ rowCounter +')\">\
							</td>\
							<td>\
							    <input type=\"text\" class=\"txt sum-site-lic\" style=\"width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;\" value='+ isolicencedtable +' \
							        name=\"new_sitelic_' + rowCounter + '\" id=\"new_sitelic_' + rowCounter + '\" \
							        oninput=\"this.value=this.value.replace(/[^0-9]/g,\\'\\');recalcTotals();\" \
							        onblur=\"validateLics('+ rowCounter +')\">\
							</td>\
							<td>$madaretary\
							    <input type=\"text\" class=\"txt sum-site-op\" style=\"width:78px; min-width:78px; max-width:78px;box-shadow: inset 0 0 3px #B2BEB5;text-align:right;\" \
							        name=\"new_siteop_' + rowCounter + '\" id=\"new_siteop_' + rowCounter + '\" value=\"0\" \
							        oninput=\"this.value=this.value.replace(/[^0-9]/g,\\'\\');recalcTotals();\" \
							        onblur=\"validateLics('+ rowCounter +')\">\
							</td>\
							<td>$madaretary1\
							    <input type=\"text\" class=\"txt sum-in\" style=\"width:78px; min-width:78px; max-width:78px;margin: 0px 0px 0px 10px;box-shadow: inset 0 0 3px #B2BEB5;text-align:right;\" \
							        name=\"new_in_meter_' + rowCounter + '\" id=\"new_in_meter_' + rowCounter + '\" value=\"0.00\" \
							        oninput=\"this.value=this.value.replace(/[^0-9.]/g,\\'\\');recalcTotals();calculateCEMS('+ rowCounter +');\" \
							        onblur=\"if(this.value){this.value=parseFloat(this.value.replace(/,/g,\\'\\')).toLocaleString(\\'en-US\\',{minimumFractionDigits:2,maximumFractionDigits:2});}\">\
							</td>\
							<td>$madaretary1\
							    <input type=\"text\" class=\"txt sum-out\" style=\"width:78px; min-width:78px; max-width:78px;margin: 0px 0px 0px 10px;box-shadow: inset 0 0 3px #B2BEB5;text-align:right;\" \
							        name=\"new_out_meter_' + rowCounter + '\" id=\"new_out_meter_' + rowCounter + '\" value=\"0.00\" \
							        oninput=\"this.value=this.value.replace(/[^0-9.]/g,\\'\\');recalcTotals();calculateCEMS('+ rowCounter +');\" \
							        onblur=\"if(this.value){this.value=parseFloat(this.value.replace(/,/g,\\'\\')).toLocaleString(\\'en-US\\',{minimumFractionDigits:2,maximumFractionDigits:2});}\">\
							</td>\
							<td>$madaretary1\
							    <input type=\"text\" class=\"txt sum-jackpot\" style=\"width:78px; min-width:78px; max-width:78px;margin: 0px 0px 0px 10px;box-shadow: inset 0 0 3px #B2BEB5;text-align:right;\" \
							        name=\"new_jackpot_' + rowCounter + '\" id=\"new_jackpot_' + rowCounter + '\" value=\"0.00\" \
							        oninput=\"this.value=this.value.replace(/[^0-9.]/g,\\'\\');recalcTotals();calculateCEMS('+ rowCounter +');\" \
							        onblur=\"if(this.value){this.value=parseFloat(this.value.replace(/,/g,\\'\\')).toLocaleString(\\'en-US\\',{minimumFractionDigits:2,maximumFractionDigits:2});}\">\
							</td>\
							<td>\
							    <input type=\"text\" class=\"txt sum-adj\" style=\"width:80px; min-width:80px; max-width:80px;box-shadow: inset 0 0 3px #B2BEB5;text-align:right;\" \
							        name=\"new_adj_' + rowCounter + '\" id=\"new_adj_' + rowCounter + '\" value=\"0.00\" \
							        oninput=\"this.value=this.value.replace(/[^0-9.]/g,\\'\\');recalcTotals();\">\
							</td>\
							<td>\
							    <input type=\"text\" class=\"txt sum-cash\" style=\"width:80px; min-width:80px; max-width:80px;box-shadow: inset 0 0 3px #B2BEB5;text-align:right;\" \
							        name=\"new_cash_' + rowCounter + '\" id=\"new_cash_' + rowCounter + '\" value=\"0.00\" \
							        oninput=\"this.value=this.value.replace(/[^0-9.]/g,\\'\\');recalcTotals();\" \
							        onblur=\"if(this.value){this.value=parseFloat(this.value.replace(/,/g,\\'\\')).toLocaleString(\\'en-US\\',{minimumFractionDigits:2,maximumFractionDigits:2});}\">\
							</td>\
							<td>\
							    <input type=\"text\" class=\"txt sum-cems\" style=\"width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right;\" \
							        name=\"new_cems_' + rowCounter + '\" id=\"new_cems_' + rowCounter + '\" value=\"0.00\" \
							       oninput=\"this.value=this.value.replace(/[^0-9.]/g,\'\');\
			                        let val=parseFloat(this.value.replace(/,/g,\'\'))||0;\
			                        document.getElementById(\\'new_levy_'+rowCounter+'\\').value=(val*levyPercent).toLocaleString(\\'en-US\\',{minimumFractionDigits:2,maximumFractionDigits:2});\"\
			                    onblur=\"if(this.value){this.value=parseFloat(this.value.replace(/,/g,\'\')).toLocaleString(\\'en-US\\',{minimumFractionDigits:2,maximumFractionDigits:2});calculateLevy(this, levyPercent);recalcTotals();}\" readonly>\
							</td>\
							<td>\
							    <input type=\"text\" class=\"txt sum-levy\" style=\"width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;\" \
							        name=\"new_levy_' + rowCounter + '\" id=\"new_levy_' + rowCounter + '\" value=\"0.00\" readonly>\
							</td>\
							<td style=\"padding:5px\">\
							    <button type=\"button\" style=\"background-color: lightgreen; border: 1px solid #008000; padding: 4px 10px; border-radius: 4px;\" class=\"addRow\">+</button>\
							    <button type=\"button\" style=\"background-color: red; border: 1px solid #008000; padding: 4px 10px; border-radius: 4px;\" class=\"removeRow\">-</button>\
							</td>';

			            row.after(newRow);
			            const firstRowBtns = table.querySelector('tr:first-child td:last-child');
			            if(firstRowBtns){
			                const minusBtn = firstRowBtns.querySelector('.removeRow');
			                if(minusBtn) minusBtn.remove();
			            }
			        }
			
					table.addEventListener('click', function(e){
						if (e.target.classList.contains('removeRow')) {
						    const row = e.target.closest('tr');
						    if(!row) return;
						
						    // Clear hidden inputs inside the row
						    row.querySelectorAll('input[type=\"hidden\"]').forEach(input => {
						        if(input.name.startsWith('line_id_')) {
						        	const trId = 'old_'+input.id; 
						        	var inputEpty	=	document.getElementById(trId);
						            inputEpty.value = '';
						        }
						    });
						
						    row.remove();
						    recalcTotals();
						}
					});
			    });
			});
	

function validateLics(key) {

    let lic  = document.getElementById('new_machlic_' + key);
    let ops  = document.getElementById('new_machop_' + key);
    let lic1 = document.getElementById('new_sitelic_' + key);
    let ops1 = document.getElementById('new_siteop_' + key);

    let errorDiv = document.getElementById('error_message');

    let licVal  = parseInt((lic?.value  || '0').replace(/,/g, ''), 10);
    let opsVal  = parseInt((ops?.value  || '0').replace(/,/g, ''), 10);
    let licVal1 = parseInt((lic1?.value || '0').replace(/,/g, ''), 10);
    let opsVal1 = parseInt((ops1?.value || '0').replace(/,/g, ''), 10);

    // Machine Validation
    if (opsVal > licVal) {
        errorDiv.innerText = 'Error: Operational equipment must be less than or equal to licensed equipment.';
        ops.focus();
        return false;
    }

    // Site Validation
    if (opsVal1 > licVal1) {
        errorDiv.innerText = 'Error: Operational equipment must be less than or equal to licensed equipment.';
        ops1.focus();
        return false;
    }

    errorDiv.innerText = '';
    return true;
}



function validateOps(key) {

    let lic2 = document.getElementById(key + '_mach_lic');
    let ops2 = document.getElementById(key + '_mach_op');
    let lic3 = document.getElementById(key + '_site_lic');
    let ops3 = document.getElementById(key + '_site_op');

    let errorDiv = document.getElementById('error_message');

    let licVal2 = parseInt((lic2?.value || '0').replace(/,/g, ''), 10);
    let opsVal2 = parseInt((ops2?.value || '0').replace(/,/g, ''), 10);
    let licVal3 = parseInt((lic3?.value || '0').replace(/,/g, ''), 10);
    let opsVal3 = parseInt((ops3?.value || '0').replace(/,/g, ''), 10);

    if (opsVal2 > licVal2) {
        errorDiv.innerText = 'Error: Operational equipment must be less than or equal to licensed equipment.';
        ops2.focus();
        return false;
    }

    if (opsVal3 > licVal3) {
        errorDiv.innerText = 'Error: Operational equipment must be less than or equal to licensed equipment.';
        ops3.focus();
        return false;
    }

    errorDiv.innerText = '';
    return true;
}

function validateForm() {

    let errorLic = document.getElementById('error_message');

    if (errorLic) {
        errorLic.innerText = \"\";
        errorLic.style.display = \"none\";
    }

	function showError(message, focusElement = null) {
	
	    if (errorLic) {
	
	        errorLic.innerText = message;
	        errorLic.style.display = \"block\";
	
	        errorLic.scrollIntoView({
	            behavior: 'smooth',
	            block: 'center'
	        });
	    }
	
	    if (focusElement) {
	
	        setTimeout(() => {
	
	            errorLic.scrollIntoView({
	                behavior: 'smooth',
	                block: 'center'
	            });
	
	            focusElement.focus({
	                preventScroll: true
	            });
	
	        }, 100);
	    }
	
	    return false;
	}

	// Licensed vs Operational Validation
	let licFields = document.querySelectorAll(\"input[name^='new_lic_']\");
	
	for (let i = 0; i < licFields.length; i++) {
	
	    let lic = licFields[i];
	
	    // Skip display fields
	    if (lic.name.includes('_display')) {
	        continue;
	    }
	
	    // Get index
	    let key = lic.id.replace('new_lic_', '');
	
	    let opsDisplay = document.getElementById('new_machop_' + key + '_display');
	
	    if (opsDisplay) {
	
	        let licVal = parseInt(
	            (lic.value || '0').replace(/,/g, ''),
	            10
	        ) || 0;
	
	        let opsVal = parseInt(
	            (opsDisplay.value || '0').replace(/,/g, ''),
	            10
	        ) || 0;
	
	        // Operational cannot exceed Licensed
	        if (opsVal > licVal) {
	
	            return showError(
	                'Error: Operational equipment must be less than or equal to licensed equipment.',
	                opsDisplay
	            );
	        }
	    }
	}
	
	
    let cemsFields = document.querySelectorAll(
        \"input[name^='new_cems_'], input[name$='_cems_display']\"
    );

    for (let i = 0; i < cemsFields.length; i++) {

        let cems = cemsFields[i];

        if (cems.type === 'hidden') {
            continue;
        }

        let key = '';

        if (cems.id.startsWith('new_cems_')) {

            key = cems.id.replace('new_cems_', '');

            var machOp = document.getElementById('new_machop_' + key);
            var siteOp = document.getElementById('new_siteop_' + key);

        } else {

            key = cems.id
                .replace('new_', '')
                .replace('_cems_display', '');

            var machOp = document.getElementById(
                'new_' + key + '_mach_op_display'
            );

            var siteOp = document.getElementById(
                'new_' + key + '_site_op_display'
            );
        }

        let cemsVal = parseFloat(
            (cems.value || '0').replace(/,/g, '')
        ) || 0;

        let machOpVal = machOp
            ? parseInt(
                (machOp.value || '0').replace(/,/g, ''),
                10
            ) || 0
            : 0;

        let siteOpVal = siteOp
            ? parseInt(
                (siteOp.value || '0').replace(/,/g, ''),
                10
            ) || 0
            : 0;

        // Machine Operational validation
        if (cemsVal > 0 && machOpVal <= 0) {

            showError(
                'Error: Operational machines is required when GGR is entered.',
                machOp
            );

            return false;
        }

        // Site Operational validation
        if (cemsVal > 0 && siteOpVal <= 0) {

            showError(
                'Error: Operational sites is required when GGR is entered.',
                siteOp
            );

            return false;
        }
    }


    // Declaration Fields
    let nameField = document.getElementsByName('sign_name')[0];
    let capacityField = document.getElementsByName('sign_capacity')[0];
    let dateField = document.getElementsByName('sign_date')[0];
    let checkboxField = document.getElementsByName('new_declaration_display')[0];

    let name = nameField ? nameField.value.trim() : \"\";
    let capacity = capacityField ? capacityField.value.trim() : \"\";
    let date = dateField ? dateField.value.trim() : \"\";
    let checkbox = checkboxField ? checkboxField.checked : false;

    let errorDiv = document.getElementById('errorMsg');

    if (errorDiv) {
        errorDiv.style.display = 'none';
        errorDiv.innerHTML = '';
    }

    let errors = [];

    if (name === '') errors.push('Name is required');
    if (capacity === '') errors.push('Capacity is required');
    if (date === '') errors.push('Date is required');
    if (!checkbox) errors.push('Declaration must be accepted');

    if (errors.length > 0) {

        if (errorDiv) {

            errorDiv.innerHTML = errors.join('<br>');
            errorDiv.style.display = 'block';

            errorDiv.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
        }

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

    </script>";

    fw_output($str,"script");
}
	
?>