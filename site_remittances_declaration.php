<?php

// remittances_declarations.php
	$dovar="plumbee";
	if ($dovar != "plumbee") dovarError();
	$_POSTDATA=$_POST;
	fw_output("<script type='text/javascript'>openPopup(300,100,1100,600)</script>\n", "script");
	fw_output(popupBand("Remittances Declaration", "")); 

    $sql = "selrec licensenumber, industry, monthyear, recordstatus, wageringsystem, tradingname, businessname, custrefno, uploadtype
    		FROM _pb_remittancehead
            WHERE recordtype='Remittances Upload' AND id='".$_REQDATA['hid']."'";
    $data = getValueForPS($sql);
	
	if($data['industry'] == 'Site'){
		formpagesiteoperator($_REQDATA, $_POSTDATA, $data);
	}else {
    	$str .= "<div style='padding:10px; margin:20px 20px; border:1px solid #b28f59; background:#fff; color:#333; font-size:14px; border-radius:5px;'>
            This is " . htmlspecialchars($industry) . "
          </div>";
    	fw_output($str);
	}
	
	
	function formpagesiteoperator($_REQDATA, $_POSTDATA, $data = array()) {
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
    if ($hdr = PW_fetchArray($existingheaderdata)) $existingId = $hdr['id'];

    if ($existingId) {
        $exstinglinesdata = PW_sql2rsPS("
            selrec * FROM _pb_gambling_declarartions_lines
            WHERE linkedto = '_pb_remittancehead'
              AND status   = 'Active'
              AND linkedid = '".$_REQUEST['hid']."' order by slno
        "); 
        while ($row = PW_fetchArray($exstinglinesdata)) {
            $existingLines[$row['details']] = $row;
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
	
	    // --- Process existing lines (update / delete) ---
	    foreach ($existingLines as $line) {
	        $Idexist = $_POSTDATA['line_id_exist' . $slno] ?? '';
	        $oldId   = $_POSTDATA['old_line_id_' . $slno] ?? '';
	
	        // If row was removed (no oldId), delete from DB when an existing id is present
	        if (empty($oldId)) {
	            if (!empty($Idexist)) {
	                $decodedId = pw_dec($Idexist);
	                // fixed SQL: use DELETE FROM ... WHERE id=...
	                $delSql = "DELETE FROM _pb_gambling_declarartions_lines WHERE id='" . $decodedId . "'";
	                PW_execute($delSql);
	            }
	            // increment slno and continue
	            $slno++;
	            continue;
	        }
	
	        // Normal Update
		    if (!empty($oldId)) {
		        $lineid = pw_dec($oldId);
		
		        $key = "line{$slno}";
		
		        $name     = trim($_POSTDATA[$key.'_name'] ?? $line['details']);
		        $machLic  = floatval(str_replace(',', '', $_POSTDATA[$key.'_mach_lic'] ?? 0));
		        $machOp   = floatval(str_replace(',', '', $_POSTDATA[$key.'_mach_op'] ?? 0));
		        $siteLic  = floatval(str_replace(',', '', $_POSTDATA[$key.'_site_lic'] ?? 0));
		        $siteOp   = floatval(str_replace(',', '', $_POSTDATA[$key.'_site_op'] ?? 0));
		        $cash     = floatval(str_replace(',', '', $_POSTDATA[$key.'_cash'] ?? 0));
		        $cems     = floatval(str_replace(',', '', $_POSTDATA[$key.'_cems'] ?? 0));
		        $adj      = floatval(str_replace(',', '', $_POSTDATA[$key.'_adj'] ?? 0));
		        $levy     = floatval(str_replace(',', '', $_POSTDATA[$key.'_levy'] ?? 0));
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
		            'lic_1'              => $machLic,
		            'ops_1'              => $machOp,
		            'lic_2'              => $siteLic,
		            'ops_2'              => $siteOp,
		            'grossgambling1'     => $cash,
		            'grossgambling2'     => $cems,
	                'clearanceggr'       => $clearanceggr,
		            'clearancelevy'      => $clearancelevy,
		            // 'txt2'        => $adj,
		            'slno'          =>$slno,
		            'levypayable'        => $levy,
		            'status'             => 'Active'
		        ];
		
		        updateRecord($dsLine, "_pb_gambling_declarartions_lines");
		
		    }
		
		    $slno++;
		}
	
	    // --- Insert new rows ---
		$l = 0;
		
		$maxIndex = 0;
		foreach ($_POSTDATA as $key => $val) {
		    if (preg_match('/^new_name_(\d+)$/', $key, $m)) {
		        $maxIndex = max($maxIndex, (int)$m[1]);
		    }
		}
		
		for ($i = 0; $i <= $maxIndex; $i++) {
		
		    if (!isset($_POSTDATA['new_name_'.$i])) continue;
		
		    $wageringsystem = trim($_POSTDATA['new_name_'.$i]);
		    if ($wageringsystem == '') continue;
		
		    $name = trim($_POSTDATA['new_details_'.$i] ?? '');
		
		    $machLic  = floatval($_POSTDATA['new_machlic_'.$i] ?? 0);
		    $machOp   = floatval($_POSTDATA['new_machop_'.$i] ?? 0);
		    $siteLic  = floatval($_POSTDATA['new_sitelic_'.$i] ?? 0);
		    $siteOp   = floatval($_POSTDATA['new_siteop_'.$i] ?? 0);
		
		    $cash     = floatval(str_replace(',', '', $_POSTDATA['new_cash_'.$i] ?? 0));
		    $cems     = floatval(str_replace(',', '', $_POSTDATA['new_cems_'.$i] ?? 0));
		    $adj      = floatval(str_replace(',', '', $_POSTDATA['new_adj_'.$i] ?? 0));
		    $levy     = floatval(str_replace(',', '', $_POSTDATA['new_levy_'.$i] ?? 0));
		
		    $clearanceggr  = ($i == 0) ? floatval(str_replace(',', '', $_POSTDATA['new_clearance_0'] ?? 0)) : 0;
		    $clearancelevy = ($i == 0) ? floatval(str_replace(',', '', $_POSTDATA['new_clearance_levy_0'] ?? 0)) : 0;
		    
		    $total_mach_lic += $machLic;
		    $total_mach_op  += $machOp;
		    $total_site_lic += $siteLic;
		    $total_site_op  += $siteOp;
		    $total_cash     += $cash;
		    $total_cems     += $cems + $clearanceggr;
		    $total_adj      += $adj;
		    $total_levy     += $levy + $clearancelevy;
		
		    $dsLine = [
		        'recordtype'         => "Remittances Declarations Lines",
		        'linkedid'           => $_REQUEST['hid'],
		        'linkedto'           => '_pb_remittancehead',
		        'details'            => $name,
		        'wageringsystem'     => $wageringsystem,
		        'lic_1'              => $machLic,
		        'ops_1'              => $machOp,
		        'lic_2'              => $siteLic,
		        'ops_2'              => $siteOp,
		        'grossgambling1'     => $cash,
		        'grossgambling2'     => $cems,
		        'clearanceggr'       => $clearanceggr,
		        'clearancelevy'      => $clearancelevy,
		        'licenseepremesis'   => $tradingname_val,
		        'txt2'               => $adj,
		        'slno'               => $l,
		        'levypayable'        => $levy,
		        'status'             => 'Active'
		    ];
		    insertRecord($dsLine, "_pb_gambling_declarartions_lines");
		    
		    	// === Update remittance head ===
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
	
	    if ($l > 0) {
	        $_SESSION['postbackMsg'] = "Declaration Submitted Successfully";
	        fw_output("\n<script>o=parent.frames['listf'];o.location.reload();</script>\n", "script");
	    }
	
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
	
	    $msg = "<div style='text-align:left;color:green;font-weight:bold;margin-left:25px'>
	      Declaration " . ($existingId ? "Updated" : "Submitted") . " Successfully!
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

    if ($hdr = PW_fetchArray($existingheaderdata)) $existingId = $hdr['id'];

    if ($existingId) {
        $exstinglinesdata = PW_sql2rsPS("
            selrec * FROM _pb_gambling_declarartions_lines
            WHERE linkedto = '_pb_remittancehead'
              AND status   = 'Active'
              AND linkedid = '".$_REQUEST['hid']."' order by slno
        "); 
        while ($row = PW_fetchArray($exstinglinesdata)) {
            $existingLines[$row['details']] = $row;
        }
    }
    // Checkbox handling
    $checkbox = $hdr['checkbox'] ?? 0;
    $checkedAttr = ($checkbox == 1) ? "checked" : "";

    $imgeattachdata = getValueForPS("selrec att.encfilename from _pb_attachments att inner join _pb_setup setup on setup.id = att.linkedid and setup.status='Active' where att.subject='Declarations logo' ");

    // Start HTML
    $str = "<div id='printtable' class='container'>".formTagOpen("f1 onsubmit=\"return onFormSubmit();\"")."
    <h3 align='center' style='margin-top:50px;'><b>SITE OPERATOR MONTHLY DECLARATION</b></h3><br>".$msg;
    $msg;

    $str .= " <table border='0' style='border-collapse:collapse;font-size:14px;margin-left:4px; width:100%;'>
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
            		<img style='margin-left:56%; max-width:80%; height:150px;' src='".APPFULLPATH."do.php?".pw_enc("pw=Fw_imageview.php&rq1=".$imgeattachdata)."'>
        		</td>
			</tr>
			</table><br>";

    // Table headers
	$str .= "<table id='declarationTable' border='1' 
	    style='border-collapse:collapse;border-color:#000;width:995px;margin:0 auto;font-size:14px;text-align:center;'>
	
	    <!-- Header -->
	    <tr style='background:#002060;color:#fff;'>
	        <th rowspan='2' style='padding:5px;text-align:center;'>Details</th>
	        <th rowspan='2' style='padding:5px;text-align:center;'>Wagering System</th>
	        <th colspan='2' style='padding:5px;text-align:center;'>Machines</th>
	        <th colspan='2' style='padding:5px;text-align:center;'>Sites</th>
	        <th colspan='2' style='padding:5px;text-align:center;'>Gross Gambling Revenue</th>
	        <th rowspan='2' style='padding:5px;text-align:center;'>Adjustments<br>affecting</th>
	        <th rowspan='2' style='padding:5px;text-align:center'>Levy Payable</th>";
	
	if ($disabled != 'disabled') {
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
	        $existingAdj  = $line['adjustments'] ?? 0;
	        $existingLevy = $line['levypayable'] ?? '';
	        $wageringsystemName = $line['wageringsystem'];
	
	        $existingCemsDisplay = ($existingCems == 0 || $existingCems == '0.00') ? '' : $existingCems;
	
	        // Buttons
	        if ($disabled != 'disabled') {
	            if ($ki == 0) {
	                $buttons = '<button type="button" style="background-color: lightgreen; border:1px solid #008000; padding:4px 10px; border-radius:4px;" class="addRow">+</button>';
	            } else {
	                $buttons = '<button type="button" style="background-color: lightgreen; border:1px solid #008000; padding:4px 10px; border-radius:4px;" class="addRow">+</button>
	                            <button type="button" style="background-color: red; border:1px solid #008000; padding:4px 10px; border-radius:4px;" class="removeRow">-</button>';
	            }
	        } else {
	            $buttons = ''; // disable action column
	        }
	
	        $str .= "
	        <input type='hidden' id='line_id_exist{$ki}' name='line_id_exist{$ki}' value='{$lineIdEnc}' />
	        <input type='hidden' id='old_line_id_{$ki}' name='old_line_id_{$ki}' value='{$lineIdEnc}' />
	        <tr id='row_{$ki}'>
	            <td style='display:none;'>
	                <input type='hidden' id='line_id_{$ki}' name='line_id_{$ki}' value='{$lineIdEnc}' />
	            </td>

	            <td style='padding:5px;text-align:left;'>
	                <input type='text' class='txt' name='{$keyPrefix}_name' id='{$keyPrefix}_name' style='width:100px;min-width:100px;max-width:100px;border:transparent;' value='{$name}' $disabled/>
	            </td>
	            <td style='padding:5px;text-align:left;'>
				    ".$wageringsystemName."
				    <input type='hidden' name='line{$ki}_wageringsystem' value=\"".$wageringsystemName."\" />
				</td>
	            <td><input type='text' class='txt sum-mach-lic' name='{$keyPrefix}_mach_lic' id='{$keyPrefix}_mach_lic' style='width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;' value='".number_format($machLic)."' oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();\" onblur=\"validateOps('$keyPrefix');\" $disabled/></td>
	            <td><input type='text' class='txt sum-mach-op' name='{$keyPrefix}_mach_op' id='{$keyPrefix}_mach_op' style='width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;' value='".number_format($machOp)."' oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();\" onblur=\"validateOps('$keyPrefix');\" $disabled/></td>
	            <td><input type='text' class='txt sum-site-lic' name='{$keyPrefix}_site_lic' id='{$keyPrefix}_site_lic' style='width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;' value='".number_format($siteLic)."' oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();\" onblur=\"validateOps('$keyPrefix');\" $disabled/></td>
	            <td><input type='text' class='txt sum-site-op' name='{$keyPrefix}_site_op' id='{$keyPrefix}_site_op' style='width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;' value='".number_format($siteOp)."' oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();\" onblur=\"validateOps('$keyPrefix');\" $disabled/></td>
	            <td><input type='text' class='txt sum-cash' name='{$keyPrefix}_cash' id='{$keyPrefix}_cash' style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right;' value='".number_format($existingCash, 2)."' oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');recalcTotals();\" $disabled/></td>
	            <td><input type='text' class='txt sum-cems' name='{$keyPrefix}_cems' id='{$keyPrefix}_cems' style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right;' value='".number_format($existingCemsDisplay, 2)."' 
	                oninput=\"
	                    this.value=this.value.replace(/[^0-9.]/g,'');
	                    let val=parseFloat(this.value.replace(/,/g,''))||0;
	                    document.getElementById('{$keyPrefix}_levy').value=(val*{$levysdata}/100).toFixed(2);
	                    recalcTotals();
	                \"
	                onblur=\"
	                    if(this.value){
	                        this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
	                        recalcTotals();
	                    }
	                \" $disabled/>
	            </td>
	            <td><input type='text' class='txt sum-adj' name='{$keyPrefix}_adj' id='{$keyPrefix}_adj' style='width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;' value='{$existingAdj}' oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');recalcTotals();\" $disabled/></td>
	            <td><input type='text' class='txt sum-levy' name='{$keyPrefix}_levy' id='{$keyPrefix}_levy' style='width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;' readonly value='".number_format($existingLevy, 2)."' $disabled/></td>";
		if ($disabled != 'disabled') {
	       $str.="     <td style='padding:5px;'>
	                		{$buttons} 
				        </td>";
		}


	        $ki++;
	    }
		$line = current(array_filter($existingLines, fn($l) =>
		    floatval($l['clearanceggr'] ?? 0) > 0 ||
		    floatval($l['clearancelevy'] ?? 0) > 0
		));
		
		$existingclearance     = $line['clearanceggr'] ?? 0;
		$existingclearanceLevy = $line['clearancelevy'] ?? 0;
	    	$str.="</tr>
			<tr style='color:#000;'>
			    <td style='padding:6px;text-align:left;font-size:13px'>Clearance</td>
			    <td colspan='6'></td>
			    <td style='border-top:1px solid black;text-align:right'>";

				    $str .= "
			        <input type='text'
					    name='{$keyPrefix}_clearance' id='{$keyPrefix}_clearance' class='txt sum-cems'
					    value='".number_format($existingclearance ?? 0, 2)."'
					    style='width:80px; min-width:100px; max-width:100px;border:transparent;text-align:right;margin-right:5px'
					    oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
					             calculateUnclaimedLevy(this);
					             recalcTotals();\"
					    onblur=\"if(this.value){
					        this.value=parseFloat(this.value.replace(/,/g,''))
					        .toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
					    }\"
					 $disabled/>";
					
					$str.="<td style='text-align:right'></td>";
					$str .= "
					    </td>
					    <td style='text-align:right'>
					        <input type='text'
							    name='{$keyPrefix}_clearance_levy'
							    id='{$keyPrefix}_clearance_levy'
							    class='txt sum-levy'
							    value='".number_format($existingclearanceLevy ?? 0, 2)."'
							    style='width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;margin-right:10px'
							    readonly
							$disabled/>
					    </td>
				</tr>
			    <td style='padding:5px;width:100px;display:none'>{$buttons}</td>
			</tr>";
	} else {
	    // Empty state row
	    $addButton = ($disabled != 'disabled') 
	        ? '<button type="button" style="background-color: lightgreen; border:1px solid #008000; padding:4px 10px; border-radius:4px;" class="addRow">+</button>'
	        : '';

$index = 0;

foreach ($wageringsystem_arr as $wsName) {

    $str .= "
    <tr id='row_{$index}'>
        
        <td style='padding:5px;text-align:left;'>
	            <input type='text' class='txt' name='new_details_{$index}' id='new_details_{$index}' style='width:100px;min-width:100px;max-width:100px;border:transparent;' $disabled/>
	    </td>
	    
	    <td style='padding:5px;text-align:left;'>
		    ".$wsName."
		    <input type='hidden' name='new_name_{$index}' id='new_name_{$index}' value=\"".$wsName."\" />
		</td>

        <td><input type='text' class='txt sum-mach-lic' name='new_machlic_{$index}' id='new_machlic_{$index}' 
            style='width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;' 
            oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();\" 
            onblur=\"validateLics('{$index}'); if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US');\" $disabled/></td>

        <td><input type='text' class='txt sum-mach-op' name='new_machop_{$index}' id='new_machop_{$index}' 
            style='width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;' 
            oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();\" 
            onblur=\"validateLics('{$index}'); if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US');\" $disabled/></td>

        <td><input type='text' class='txt sum-site-lic' name='new_sitelic_{$index}' id='new_sitelic_{$index}' 
            style='width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;' 
            oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();\" 
            onblur=\"validateLics('{$index}'); if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US');\" $disabled/></td>

        <td><input type='text' class='txt sum-site-op' name='new_siteop_{$index}' id='new_siteop_{$index}' 
            style='width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;' 
            oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();\" 
            onblur=\"validateLics('{$index}'); if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US');\" $disabled/></td>

        <td><input type='text' class='txt sum-cash' name='new_cash_{$index}' id='new_cash_{$index}' 
            style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right;' 
            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');recalcTotals();\" 
            onblur=\"if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});recalcTotals();\" $disabled/></td>

        <td><input type='text' class='txt sum-cems' name='new_cems_{$index}' id='new_cems_{$index}' 
            style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right;' 
            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');calculateLevy(this,{$levysdata});recalcTotals();\" 
            onblur=\"if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});recalcTotals();\" $disabled/></td>
            
        <td><input type='text' class='txt sum-adj' name='new_adj_{$index}' id='new_adj_{$index}' 
            style='width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;' 
            oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');recalcTotals();\" $disabled/></td>

        <td><input type='text' class='txt sum-levy' name='new_levy_{$index}' id='new_levy_{$index}' 
            style='width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;' readonly $disabled/></td>";

    if ($disabled != 'disabled') {
        $str .= "<td style='padding:5px;width:150px'>{$addButton}</td>";
    }

    $str .= "</tr>";

    $index++;
}

$str.="	
           <tr style='color:#000;'>
			    <td style='padding:6px;text-align:left;font-size:13px'>Clearance</td>
			    <td colspan='6'></td>
			    <td style='border-top:1px solid black;text-align:right'>";
	        if ($disabled != 'disabled')  {
			    $str .= "
		        <input type='text'
				    name='new_clearance_0'
				    id='new_clearance_0'
				    class='txt sum-cems'
				    style='width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;margin-right:10px'
				    oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');
				             calculateUnclaimedLevy(this);
				             recalcTotals();\"
				    onblur=\"if(this.value){
				        this.value=parseFloat(this.value.replace(/,/g,''))
				        .toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
				    }\"
				/>";
			}
			$str.="<td style='text-align:right'></td>";
			$str .= "
			    </td>
			    <td style='text-align:right'>
	       			<input type='text'
					    name='new_clearance_levy_0'
					    id='new_clearance_levy_0'
					    class='txt sum-levy'
					    value='0.00'
					    style='width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;margin-right:10px'
					    readonly
					/>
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


	// TOTAL row aligned with 9 columns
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
	
	    $existingCashtotal += (float)$existingCash; 
	    $machLictotal += (float)$machLic;
	    $machOptotal += (float)$machOp;
	    $siteLictotal += (float)$siteLic; 
	    $siteOptotal += (float)$siteOp; 
	}


	$str .= "<tr style='font-weight:bold;'>
	    <td style='padding:5px;text-align:left;'><b>TOTAL</b></td>
	    <td></td>
	    <td id='total_mach_lic' style='text-align:right;padding:3px;'>".number_format($machLictotal)."</td>
	    <td id='total_mach_op' style='text-align:right;padding:3px;'>".number_format($machOptotal)."</td>
	    <td id='total_site_lic' style='text-align:right;padding:3px;'>".number_format($siteLictotal)."</td>
	    <td id='total_site_op' style='text-align:right;padding:3px;'>".number_format($siteOptotal)."</td>
	    <td id='total_cash' style='text-align:right;padding:3px;'>".number_format($existingCashtotal, 2)."</td>
	    <td id='total_cems' style='text-align:right;padding:3px;'>{$totalCemsDisplay}</td>
	    <td id='total_adj' style='text-align:right;padding:3px;'>0</td>
	    <td id='total_levy' style='text-align:right;padding:3px;'>{$totalLevyDisplay}</td>
	    <td id='' style='text-align:right;padding:3px;'></td>
	</tr>
	</table>
	</div><br>";


	// After the main declaration table
	$str .= "
		<div style='width:900px;margin:0 auto;font-size:13px;'>
		</div>
		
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
    
    
    const levyPercent = $levysdata;

	function calculateLevy(input, levyPercent){
	    
	    let val = parseFloat(input.value.replace(/,/g, '')) || 0;
	    let row = input.closest('tr');
	    let levyField = row.querySelector('.sum-levy');
	    if(levyField){
	        let levy = val * (levyPercent/100);
	        levyField.value = levy.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
	    }
	}
	
	function recalcTotals() {
	    let machLicTotal = 0, machOpTotal = 0, siteLicTotal = 0, siteOpTotal = 0;
	    let cashTotal = 0, cemsTotal = 0, adjTotal = 0, levyTotal = 0;
	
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
	
	    // Update TOTAL row display
	    document.getElementById('total_mach_lic').textContent = machLicTotal.toLocaleString('en-US');
	    document.getElementById('total_mach_op').textContent = machOpTotal.toLocaleString('en-US');
	    document.getElementById('total_site_lic').textContent = siteLicTotal.toLocaleString('en-US');
	    document.getElementById('total_site_op').textContent = siteOpTotal.toLocaleString('en-US');
	    document.getElementById('total_cash').textContent = cashTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
	    document.getElementById('total_cems').textContent = cemsTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
	    document.getElementById('total_adj').textContent = adjTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
	    document.getElementById('total_levy').textContent = levyTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
	}

	// Add/Remove dynamic rows
	document.addEventListener('DOMContentLoaded',function(){
			    const table = document.getElementById('declarationTable');
			    let rowCounter = document.querySelectorAll('[name^=\"new_name_\"]').length - 1;
			
			    table.addEventListener('click',function(e){
			        if(e.target.classList.contains('addRow')){
			            let row = e.target.closest('tr');
			            rowCounter++;
			            
						let wsValue = row.querySelector('td:nth-child(2)') 
						              ? row.querySelector('td:nth-child(2)').innerText.trim() 
						              : '';
						                  
						let newRow = document.createElement('tr');
			            newRow.innerHTML = '<td style=\"padding:5px;text-align:left;\">\
							    <input type=\"text\" class=\"txt\" style=\"width:100px;min-width:100px; max-width:100px;border:transparent;\" \
							        name=\"new_details_' + rowCounter + '\" id=\"new_details_' + rowCounter + '\" />\
							</td>\
							<td style=\"padding:5px;text-align:left;\">\
							    ' + wsValue + '\
							    <input type=\"hidden\" name=\"new_name_' + rowCounter + '\" value=\"' + wsValue + '\">\
							</td>\
							<td>\
							    <input type=\"text\" class=\"txt sum-mach-lic\" style=\"width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;\" \
							        name=\"new_machlic_' + rowCounter + '\" id=\"new_machlic_' + rowCounter + '\" \
							        oninput=\"this.value=this.value.replace(/[^0-9]/g,\\'\\');recalcTotals();\" \
							        onblur=\"validateLics('+ rowCounter +')\">\
							</td>\
							<td>\
							    <input type=\"text\" class=\"txt sum-mach-op\" style=\"width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;\" \
							        name=\"new_machop_' + rowCounter + '\" id=\"new_machop_' + rowCounter + '\" \
							        oninput=\"this.value=this.value.replace(/[^0-9]/g,\\'\\');recalcTotals();\" \
							        onblur=\"validateLics('+ rowCounter +')\">\
							</td>\
							<td>\
							    <input type=\"text\" class=\"txt sum-site-lic\" style=\"width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;\" \
							        name=\"new_sitelic_' + rowCounter + '\" id=\"new_sitelic_' + rowCounter + '\" \
							        oninput=\"this.value=this.value.replace(/[^0-9]/g,\\'\\');recalcTotals();\" \
							        onblur=\"validateLics('+ rowCounter +')\">\
							</td>\
							<td>\
							    <input type=\"text\" class=\"txt sum-site-op\" style=\"width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;\" \
							        name=\"new_siteop_' + rowCounter + '\" id=\"new_siteop_' + rowCounter + '\" \
							        oninput=\"this.value=this.value.replace(/[^0-9]/g,\\'\\');recalcTotals();\" \
							        onblur=\"validateLics('+ rowCounter +')\">\
							</td>\
							<td>\
							    <input type=\"text\" class=\"txt sum-cash\" style=\"width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right;\" \
							        name=\"new_cash_' + rowCounter + '\" id=\"new_cash_' + rowCounter + '\" \
							        oninput=\"this.value=this.value.replace(/[^0-9.]/g,\\'\\');recalcTotals();\" \
							        onblur=\"if(this.value){this.value=parseFloat(this.value.replace(/,/g,\\'\\')).toLocaleString(\\'en-US\\',{minimumFractionDigits:2,maximumFractionDigits:2});}\">\
							</td>\
							<td>\
							    <input type=\"text\" class=\"txt sum-cems\" style=\"width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right;\" \
							        name=\"new_cems_' + rowCounter + '\" id=\"new_cems_' + rowCounter + '\" \
							       oninput=\"this.value=this.value.replace(/[^0-9.]/g,\'\');\
			                        let val=parseFloat(this.value.replace(/,/g,\'\'))||0;\
			                        document.getElementById(\\'new_levy_'+rowCounter+'\\').value=(val*levyPercent).toLocaleString(\\'en-US\\',{minimumFractionDigits:2,maximumFractionDigits:2});\"\
			                    onblur=\"if(this.value){this.value=parseFloat(this.value.replace(/,/g,\'\')).toLocaleString(\\'en-US\\',{minimumFractionDigits:2,maximumFractionDigits:2});calculateLevy(this, levyPercent);recalcTotals();}\">\
							</td>\
							<td>\
							    <input type=\"text\" class=\"txt sum-adj\" style=\"width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;\" \
							        name=\"new_adj_' + rowCounter + '\" id=\"new_adj_' + rowCounter + '\" \
							        oninput=\"this.value=this.value.replace(/[^0-9.]/g,\\'\\');recalcTotals();\">\
							</td>\
							<td>\
							    <input type=\"text\" class=\"txt sum-levy\" style=\"width:80px; min-width:80px; max-width:80px;border:transparent;text-align:right;\" \
							        name=\"new_levy_' + rowCounter + '\" id=\"new_levy_' + rowCounter + '\" readonly>\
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
    errorLic.innerText = \"\";

    for (let i = 0; i < 100; i++) {

        // Existing Line Fields
        let lic  = document.getElementById('line' + i + '_mach_lic');
        let ops  = document.getElementById('line' + i + '_mach_op');
        let lic1 = document.getElementById('line' + i + '_site_lic');
        let ops1 = document.getElementById('line' + i + '_site_op');

        if (lic && ops) {
            let licVal  = parseInt((lic.value  || '0').replace(/,/g, ''), 10);
            let opsVal  = parseInt((ops.value  || '0').replace(/,/g, ''), 10);

            if (opsVal > licVal) {
                errorLic.innerText = 'Error: Operational equipment must be less than or equal to licensed equipment.';
                ops.focus();
                return false;
            }
        }

        if (lic1 && ops1) {
            let licVal1 = parseInt((lic1.value || '0').replace(/,/g, ''), 10);
            let opsVal1 = parseInt((ops1.value || '0').replace(/,/g, ''), 10);

            if (opsVal1 > licVal1) {
                errorLic.innerText = 'Error: Operational equipment must be less than or equal to licensed equipment.';
                ops1.focus();
                return false;
            }
        }

        // New Added Lines
        let lic2 = document.getElementById('new_machlic_' + i);
        let ops2 = document.getElementById('new_machop_' + i);
        let lic3 = document.getElementById('new_sitelic_' + i);
        let ops3 = document.getElementById('new_siteop_' + i);

        if (lic2 && ops2) {
            let licVal2 = parseInt((lic2.value || '0').replace(/,/g, ''), 10);
            let opsVal2 = parseInt((ops2.value || '0').replace(/,/g, ''), 10);

            if (opsVal2 > licVal2) {
                errorLic.innerText = 'Error: Operational equipment must be less than or equal to licensed equipment.';
                ops2.focus();
                return false;
            }
        }

        if (lic3 && ops3) {
            let licVal3 = parseInt((lic3.value || '0').replace(/,/g, ''), 10);
            let opsVal3 = parseInt((ops3.value || '0').replace(/,/g, ''), 10);

            if (opsVal3 > licVal3) {
                errorLic.innerText = 'Error: Operational equipment must be less than or equal to licensed equipment.';
                ops3.focus();
                return false;
            }
        }
    }

    // Footer Validation
    let name     = document.getElementsByName('sign_name')[0].value.trim();
    let capacity = document.getElementsByName('sign_capacity')[0].value.trim();
    let date     = document.getElementsByName('sign_date')[0].value.trim();
    let checkbox = document.getElementsByName('declaration')[0].checked;

    let errorDiv = document.getElementById('errorMsg');
    errorDiv.style.display = 'none';
    errorDiv.innerHTML = '';

    let errors = [];

    if (name === '') errors.push('Name is required');
    if (capacity === '') errors.push('Capacity is required');
    if (date === '') errors.push('Date is required');
    if (!checkbox) errors.push('Declaration must be accepted');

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
    </script>";

    fw_output($str,"script");
}
	
?>



    // Money Staked vs Money Returned Validation
    let stakeFields = document.querySelectorAll(\"input[name^='new_moneystaked_']\");

    for (let i = 0; i < stakeFields.length; i++) {

        let stake = stakeFields[i];

        // Skip display fields
        if (stake.name.includes('_display')) {
            continue;
        }

        let key = stake.name.replace('new_moneystaked_', '');

        let stakeDisplay = document.getElementById('new_moneystaked_' + key + '_display');
        let returnedDisplay = document.getElementById('new_moneyreturned_' + key + '_display');

        if (returnedDisplay) {

            let stakeVal = parseFloat((stake.value || '0').replace(/,/g, '')) || 0;

            let returnedVal = parseFloat(
                (returnedDisplay.value || '0').replace(/,/g, '')
            ) || 0;

            // Money Staked Required
            if (stakeVal <= 0) {

                return showError(
                    'Error: Please enter Money Staked amount.',
                    stakeDisplay
                );
            }

            // Money Returned cannot exceed Money Staked
            if (returnedVal > stakeVal) {

                return showError(
                    'Error: Money Returned cannot be greater than Money Staked.',
                    returnedDisplay
                );
            }
        }
    }

    // Money Returned Required
    let returnedFields = document.querySelectorAll(\"input[name^='new_moneyreturned_']\");

    for (let i = 0; i < returnedFields.length; i++) {

        let returned = returnedFields[i];

        // Skip display fields
        if (returned.name.includes('_display')) {
            continue;
        }

        let key = returned.name.replace('new_moneyreturned_', '');

        let returnedDisplay = document.getElementById('new_moneyreturned_' + key + '_display');

        let returnedVal = parseFloat(
            (returned.value || '0').replace(/,/g, '')
        ) || 0;

        if (returnedVal <= 0) {

            return showError(
                'Error: Please enter Money Returned amount.',
                returnedDisplay
            );
        }
    }

    // New CEMS Validation
    let cemsFieldsNew = document.querySelectorAll(\"input[name^='new_cems_']\");

    for (let i = 0; i < cemsFieldsNew.length; i++) {

        let cems = cemsFieldsNew[i];

        // Skip display fields
        if (cems.name.includes('_display')) {
            continue;
        }

        let cemsDisplay = document.getElementById(cems.id + '_display');

        let cemsVal = parseFloat(
            (cems.value || '0').replace(/,/g, '')
        ) || 0;

        if (cemsVal <= 0) {

            return showError(
                'Error: GGR System amount must be greater than 0.',
                cemsDisplay
            );
        }
    }

    // Levy Validation
    let levyFields = document.querySelectorAll(\"input[name^='new_levy_']\");

    for (let i = 0; i < levyFields.length; i++) {

        let levy = levyFields[i];

        // Skip display fields
        if (levy.name.includes('_display')) {
            continue;
        }

        let levyDisplay = document.getElementById(levy.id + '_display');

        let levyVal = parseFloat(
            (levy.value || '0').replace(/,/g, '')
        ) || 0;

        if (levyVal <= 0) {

            return showError(
                'Error: Levy amount must be greater than 0.',
                levyDisplay
            );
        }
    }