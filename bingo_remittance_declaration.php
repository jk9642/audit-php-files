<?php

	$dovar="plumbee";
	if ($dovar != "plumbee") dovarError();
	$_POSTDATA=$_POST;
	fw_output("<script type='text/javascript'>openPopup(300,100,1100,600)</script>\n", "script");
	fw_output(popupBand("Levy Declaration")); 

    $sql = "selrec licensenumber, industry, monthyear, recordstatus, wageringsystem, tradingname, businessname, custrefno, uploadtype
    		FROM _pb_remittancehead
            WHERE (recordtype='Remittances Upload' or recordtype='Quaterly Audit Lines') AND id='".$_REQDATA['hid']."'";
    $data = getValueForPS($sql);
    
	if($data['industry'] == 'Bingo'){
		formpageBingo($_REQDATA, $_POSTDATA, $data, $result);
	}else {
    	$str .= "<div style='padding:10px; margin:20px 20px; border:1px solid #b28f59; background:#fff; color:#333; font-size:14px; border-radius:5px;'>
            This is " . htmlspecialchars($industry) . "
          </div>";
    	fw_output($str);
	}
	
function formpageBingo($_REQDATA, $_POSTDATA, $data = array(), $result) {

    $licensee        = $data['licensenumber'] ?? '';
    $industry        = $data['industry'] ?? '';
    $wageringsystem  = $data['wageringsystem'] ?? '';
    $tradingname     = $data['tradingname'] ?? '';
    $monthyear       = $data['monthyear'] ?? '';
    $recordstatus    = $data['recordstatus'] ?? '';
    $company = $data['businessname'];
    $custrefno = $data['custrefno'];
    $uploadtype = $data['uploadtype'];
    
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
    
	$disabled = "disabled";
	if ($uploadtype == 'Excel') {
	    $disabled = "disabled";
	}else {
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
	
    $month_display = preg_match("/^(\d{4})(\d{2})$/", $monthyear, $m) ? date("F Y", strtotime($m[1]."-".$m[2]."-01")) : $monthyear;

    // Levy percentage
    $levyspercentage = "selrec txt1 from _pb_lookups where status='Active' and looktype='Gambling Industry' and lookname='Bingo'";
    $levysdata       = getValueForPS($levyspercentage);
    $levyPercent     = floatval($levysdata['txt1']);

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
		$total_ops  = 0;
		$total_cems = 0;
		$total_levy = 0;
		
		$last_unclaimed = 0;
		$last_unclaimed_levy = 0;

	    $slno = 0;
	foreach ($existingLines as $line) {
	    $Idexist = $_POSTDATA['line_id_exist' . $slno] ?? '';
	    $oldId   = $_POSTDATA['old_line_id_' . $slno] ?? '';
	
	
	    // If row was removed from UI, delete from DB
	    if (empty($oldId)) {
	        if (!empty($Idexist)) {
	            $decodedId = pw_dec($Idexist);
	            $delSql = "delrec FROM _pb_gambling_declarartions_lines WHERE id='" . $decodedId . "'";
	            PW_execute($delSql);
	        }
	        $slno++;
	        continue;
	    }
	
	    // Normal update
	    if (!empty($oldId)) {
	        $lineid = pw_dec($oldId);
	
	        $keyPrefix = "line{$slno}";
	
	        $name  = trim($_POSTDATA[$keyPrefix . '_name'] ?? $line['details']);
	        $lic   = floatval(str_replace(',', '', $_POSTDATA[$keyPrefix . '_lic'] ?? $line['lic_2']));
	        $ops   = floatval(str_replace(',', '', $_POSTDATA[$keyPrefix . '_ops'] ?? $line['ops_2']));
	        $cash  = floatval(str_replace(',', '', $_POSTDATA[$keyPrefix . '_cash'] ?? $line['grossgambling1']));
	        $cems  = floatval(str_replace(',', '', $_POSTDATA[$keyPrefix . '_cems'] ?? $line['grossgambling2']));
	        $levy  = floatval(str_replace(',', '', $_POSTDATA[$keyPrefix . '_levy'] ?? $line['levypayable']));
	        $unclaimed  = floatval(str_replace(',', '', $_POSTDATA[$keyPrefix . '_unclaimed'] ?? $line['unclaimedggr']));
	        $unclaimedlevy  = floatval(str_replace(',', '', $_POSTDATA[$keyPrefix . '_unclaimed_levy'] ?? $line['unclaimedlevy']));
	        $wageringsystem = str_replace(',', '', $_POSTDATA[$keyPrefix . '_wageringsystem'] ?? 0);
	
	        // Update totals
	        $total_cash  += $cash;
	        $total_cems += $cems;
	        $total_levy += $levy;
	        
		    $last_unclaimed = $unclaimed;
			$last_unclaimed_levy = $unclaimedlevy;
	        
	        $dsLine = [
	            'id'             => $lineid,
	            'recordtype'     => "Remittances Declarations Lines",
	            'linkedid'       => $_REQUEST['hid'],
	            'linkedto'       => '_pb_remittancehead',
	            'details'        => $name,
	            'lic_2'          => $lic,
	            'ops_2'          => $ops,
	            'grossgambling1' => $cash,
	            'grossgambling2' => $cems,
	            'levypayable'    => $levy,
	            'unclaimedggr'   => $unclaimed,
	            'unclaimedlevy'  => $unclaimedlevy,
	            'wageringsystem' => $wageringsystem,
	            'status'         => 'Active'
	        ];
	        updateRecord($dsLine, "_pb_gambling_declarartions_lines");
	    }
	    $slno++;

	}
	
	
	//Handle newly added rows
// $total_cash = 0;
// $total_cems = 0;
// $total_levy = 0;
$slno = 0;

$indexes = [];

foreach ($_POSTDATA as $key => $val) {
    if (preg_match('/^new_name_(\d+)$/', $key, $m)) {
        $indexes[] = $m[1];
    }
}



foreach ($indexes as $index) {

    $name  = trim($_POSTDATA['new_name_' . $index] ?? '');
    $lic   = floatval(str_replace(',', '', $_POSTDATA['new_lic_' . $index] ?? 0));
    $ops   = floatval(str_replace(',', '', $_POSTDATA['new_ops_' . $index] ?? 0));
    $cash  = floatval(str_replace(',', '', $_POSTDATA['new_cash_' . $index] ?? 0));
    $cems  = floatval(str_replace(',', '', $_POSTDATA['new_cems_' . $index] ?? 0));
    $levy  = floatval(str_replace(',', '', $_POSTDATA['new_levy_' . $index] ?? 0));

    $wageringsystem = trim($_POSTDATA['new_wageringsystem_' . $index] ?? '');

    $unclaimed = floatval(str_replace(',', '', $_POSTDATA['new_unclaimed_0'] ?? 0));
    $unclaimedlevy = floatval(str_replace(',', '', $_POSTDATA['new_unclaimed_levy_0'] ?? 0));

    if ($name !== '') {

        $total_cash  += $cash;
		$total_cems += $cems;
		$total_levy += $levy;

		$last_unclaimed = $unclaimed;
		$last_unclaimed_levy = $unclaimedlevy;

		
        $slno++;

        $dsLine = [
            'recordtype'     => "Remittances Declarations Lines",
            'linkedid'       => $_REQUEST['hid'],
            'linkedto'       => '_pb_remittancehead',
            'slno'           => $slno,
            'details'        => $name,
            'lic_2'          => $lic,
            'ops_2'          => $ops,
            'grossgambling1' => $cash,
            'grossgambling2' => $cems,
            'levypayable'    => $levy,
            'unclaimedggr'   => $unclaimed,
            'unclaimedlevy'  => $unclaimedlevy,
            'wageringsystem' => $wageringsystem,
            'status'         => 'Active'
        ];

        insertRecord($dsLine, "_pb_gambling_declarartions_lines");
    }
}

		
		$total_cems += $last_unclaimed;
		$total_levy += $last_unclaimed_levy;

		if($l > 0){
	    	 $_SESSION['postbackMsg']= "Declaration Submited Successfully";
		    fw_output("\n<script>o=parent.frames['listf'];o.location.reload();</script>\n","script");
	    }

    //Update or Insert Header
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

    //Update remittance head
    if (!empty($_REQUEST['hid'])) {
        $dsRemit = [
            'id'                 => $_REQUEST['hid'],
            'levies_amount'      => $total_levy,
            'declaration_status' => "Submitted"
        ];
        updateRecord($dsRemit, "_pb_remittancehead");
    }
            $msg = "<div style='text-align:left;color:green;font-weight:bold;margin-left:25px'>
              Declaration ".($existingId ? "Updated" : "Submitted")." Successfully!
            </div>";
            
            fw_output("\n<script>o=parent.frames['listf'];o.location.reload();</script>\n","script");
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
    
    $checkbox = $hdr['checkbox'] ?? 0;
    $checkedAttr = ($checkbox == 1) ? "checked" : "";

    $imgeattachdata = getValueForPS("selrec att.encfilename from _pb_attachments att inner join _pb_setup setup on setup.id = att.linkedid and setup.status='Active' where att.subject='Declarations logo' ");

    // Start HTML
    $str = "<div id='printtable' class='container'>".formTagOpen("f1 onsubmit=\"return onFormSubmit();\"")."
    <h3 align='center' style='margin-top:50px;'><b>BINGO OPERATOR MONTHLY DECLARATION</b></h3><br>".$msg;
    $str.="<div id='error_message' style='color:red;font-size:14px;margin-bottom:10px;margin-left:27px'></div>";
    $str .= " <table border='0' style='border-collapse:collapse;font-size:14px;margin-left:5px; width:100%;'>
			  <tbody>
    		<tr>
		        <td rowspan='3' style='padding:0; width:70%; vertical-align:top;'>
        	    <table border='0' style='border-collapse:separate; border-spacing:8px; width:100%;'>
                <tbody>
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

            	</tbody></table>
        		</td>
        		<td style='width:30%; text-align:right; vertical-align:top;'>
            		<img style='margin-left:30%; max-width:80%; height:150px;' src='".APPFULLPATH."do.php?".pw_enc("pw=Fw_imageview.php&rq1=".$imgeattachdata)."'>
        		</td>
			</tr>
			</tbody></table><br>";

	// Table headers
	$str .= "<table id='declarationTable' border=1 style='border-collapse:collapse;border-color:#000;width:900px;margin:0 auto;font-size:14px;text-align:center;'>
	<tbody>
	    <tr style='background:#002060;color:#fff;'>
	        <th rowspan='2' style='padding:5px;text-align:center;'>Branch</th>
	        <th rowspan='2' style='padding:5px;text-align:center;'>Wagering System</th>
	        <th colspan='2' style='padding:5px;text-align:center;'>EBT'S</th>
	        <th colspan='2' style='padding:5px;text-align:center;'>Gross Gambling Revenue</th>
	        <th rowspan='2' style='padding:5px;text-align:center;'>Levy Payable</th>
	        <th rowspan='2' style='padding:5px;text-align:center;display:none'>Action</th>
	    </tr>
	    <tr style='background:#002060;color:#fff;'>
	        <th style='padding:5px;text-align:center;'>Licensed</th>
	        <th style='padding:5px;text-align:center;'>Operational</th>
	        <th style='padding:5px;text-align:center;'>Cash</th>
	        <th style='padding:5px;text-align:center;'>System</th>
	    </tr>";

	$ki = 0;
	if (!empty($existingLines)) {
	
	    foreach ($existingLines as $line) {
	        $keyPrefix = "line{$ki}";
	        $lineIdEnc = pw_enc($line['id'] ?? '');
	        $name = $line['details'] ?? '';
	        $existingLic = isset($line['lic_2']) ? floatval(str_replace(',', '', $line['lic_2'])) : 0;
	        $existingOps = $line['ops_2'] ?? '';
	        $existingCash = isset($line['grossgambling1']) ? floatval(str_replace(',', '', $line['grossgambling1'])) : 0;
	        $existingunclaimed = $line['unclaimedggr'];
	        $existingunclaimedLevy = $line['unclaimedlevy'];
	        $existingCemsRaw = $line['grossgambling2'] ?? '';
	        $existingLevy = $line['levypayable'] ?? '';
	        $existingCemsDisplay = ($existingCemsRaw == 0 || $existingCemsRaw == '0.00') ? '' : $existingCemsRaw;
	        $totallicDisplay += $existingLic;
	        $totalCashDisplay += $existingCash;
	        $totalOpsDisplay += $existingOps;
	        
	        if ($disabled != 'disabled') {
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
	        // printr($existingLines);
	
	        $str .= "
					<tr id='row_{$ki}'>
					    <td style='display:none;'>
					    	<input type='hidden' id='line_id_exist{$ki}' name='line_id_exist{$ki}' value='{$lineIdEnc}' />
	                    	<input type='hidden' id='old_line_id_{$ki}' name='old_line_id_{$ki}' value='{$lineIdEnc}' />
					        <input type='hidden' id='line_id_{$ki}' name='line_id_{$ki}' value='{$lineIdEnc}' />
					    </td>
					    
					    <td style='padding:5px;text-align:left;'>
					        <input type='text' name='{$keyPrefix}_name' id='{$keyPrefix}_name' style='width:100px; min-width:100px; max-width:100px; border:transparent;text-align:left' value='{$name}' $disabled/>
					    </td>
					    
					    <td style='font-size:12px;padding:3px;text-align:left;width:130px; min-width:130px; max-width:130px;>
						    <span style=''>".$wageringsystem."</span>
						    <input type='hidden' name='{$keyPrefix}_wageringsystem' value='".$wageringsystem."' />
						</td>

					    <td>
					        <input type='text' class='txt sum-lic' name='{$keyPrefix}_lic' id='{$keyPrefix}_lic' style='width:100px; min-width:100px; max-width:100px; border:transparent;text-align:right'
					            value='{$existingLic}'
					            oninput=\"this.value=this.value.replace(/[^0-9]/g,''); recalcTotals();\" 
					            onblur=\"validateLics('$keyPrefix'); if(this.value){this.value=parseInt(this.value.replace(/,/g,''),10);}\" $disabled/>
					    </td>
					    <td>
					        <input type='text' class='txt sum-ops' name='{$keyPrefix}_ops' id='{$keyPrefix}_ops' style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right' 
					            value='{$existingOps}' 
					            oninput=\"this.value=this.value.replace(/[^0-9]/g,''); recalcTotals();\" 
					            onblur=\"validateLics('$keyPrefix'); if(this.value){this.value=parseInt(this.value.replace(/,/g,''),10);} \" $disabled/>
					    </td>
					    <td>
					        <input type='text' class='txt sum-cash' name='{$keyPrefix}_cash' id='{$keyPrefix}_cash' style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right' 
					            value='".number_format($existingCash, 2)."'
					            oninput=\"this.value=this.value.replace(/[^0-9.]/g,''); recalcTotals();\" 
					            onblur=\"if(this.value){this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});}\" $disabled/>
					    </td>
					    <td>
					        <input type='text' class='txt sum-cems' name='{$keyPrefix}_cems' id='{$keyPrefix}_cems' style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right' 
					            value='".number_format($existingCemsDisplay, 2)."' 
					            oninput=\"this.value=this.value.replace(/[^0-9.]/g,''); 
					                let val=parseFloat(this.value.replace(/,/g,''))||0; 
					                document.getElementById('{$keyPrefix}_levy').value=(val*{$levyPercent}/100).toFixed(2); 
					                recalcTotals();
					            \" 
					            onblur=\"if(this.value){
					                this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
					                recalcTotals();
					            }\" $disabled/>
					    </td>
					    <td>
					        <input type='text' class='txt sum-levy' name='{$keyPrefix}_levy' id='{$keyPrefix}_levy' style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right' readonly
					        value='".number_format($existingLevy, 2)."' $disabled/>
					    </td>
					    <td style='padding:5px;width:100px;display:none'>{$buttons}</td>
					</tr>";
	        $ki++;
	    }
	    
	    if ($ki > 0) {

		    $str .= "
		    <tr style='color:#000;'>
		        <td style='padding:6px;text-align:left;font-size:13px'>Unclaimed</td>
		        <td colspan='4'></td>
		        <td style='border-top:1px solid black;text-align:right'>
		            <input type='text'
		                class='txt sum-cems'
		                value='".number_format($existingunclaimed ?? 0, 2)."'
		                style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right'
		                readonly
		            />
		        </td>
		        <td style='text-align:right'>
		            <input type='text'
		                class='txt sum-levy'
		                value='".number_format($existingunclaimedLevy ?? 0, 2)."'
		                style='width:150px; min-width:150px; max-width:150px;border:transparent;text-align:right'
		                readonly
		            />
		        </td>
		    </tr>";
		}
	} else {
	    // Empty row if no existing lines
	    $addButton = ($disabled != 'disabled') 
	        ? '<button type="button" style="background-color: lightgreen; border:1px solid #008000; padding:4px 10px; border-radius:4px;" class="addRow">+</button>'
	        : '';
	
	    // $systems = explode(',', $wageringsystem_val);
$index = 0;

foreach ($wageringsystem_arr as $system) {
    $system = trim($system);

    // If you want to use system name in trading name
    $wageringsystem = $system;

    $str .= "
    <tr id='row_{$index}'>

        <td style='padding:5px;text-align:left;'>
            <input type='text' class='txt ' name='new_name_{$index}' id='new_name_{$index}' value='".$tradingname_val."' style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:left' $disabled/>
        </td>
        <td style='padding:5px;font-size:12px;text-align:left;width:150px; min-width:150px; max-width:150px;'>
		    ".$wageringsystem."
		    <input type='hidden' name='new_wageringsystem_{$index}' value='".$wageringsystem."' />
		</td>
        <td>
            <input type='text' class='txt sum-lic' name='new_lic_{$index}' id='new_lic_{$index}' style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right' 
                oninput=\"this.value=this.value.replace(/[^0-9]/g,''); recalcTotals();\" 
                onblur=\"validateLicOps('{$index}'); if(this.value){this.value=parseInt(this.value.replace(/,/g,''),10).toLocaleString('en-US');}\" $disabled/>
        </td>
        <td>
            <input type='text' class='txt sum-ops' name='new_ops_{$index}' id='new_ops_{$index}' style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right' 
                oninput=\"this.value=this.value.replace(/[^0-9]/g,''); recalcTotals();\" 
                onblur=\"validateLicOps('{$index}'); if(this.value){this.value=parseInt(this.value.replace(/,/g,''),10).toLocaleString('en-US');}\" $disabled/>
        </td>
        <td>
            <input type='text' class='txt sum-cash' name='new_cash_{$index}' id='new_cash_{$index}' style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right' 
                oninput=\"this.value=this.value.replace(/[^0-9.]/g,''); recalcTotals();\" 
                onblur=\"if(this.value){this.value=parseFloat(this.value.replace(/[^0-9.]/g,'')).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});}\" $disabled/>
        </td>
        <td>
            <input type='text' class='txt sum-cems' name='new_cems_{$index}' id='new_cems_{$index}' style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right' 
                oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');calculateLevy(this,{$levyPercent});recalcTotals();\"
                onblur=\"if(this.value)this.value=parseFloat(this.value.replace(/[^0-9.]/g,'')).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2}); recalcTotals();\" $disabled/>
        </td>
        <td>
            <input type='text' class='txt sum-levy' name='new_levy_{$index}' id='new_levy_{$index}' style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right' value='".number_format($initialLevy, 2)."' readonly $disabled/>
        </td>

        <td style='padding:5px;width:100px;display:none'>
            {$addButton}
        </td>
    </tr>";
    
        $index++;

}

	$str.="
	<tr style='color:#000;'>
	        <td style='padding:6px;text-align:left;font-size:13px'>Unclaimed</td>
	        <td colspan='4'></td>
	        <td style='border-top:1px solid black;text-align:right'>";
	        
	    if ($disabled != 'disabled')  {
	        $str .= "
	        <input type='text'
	            name='new_unclaimed_0'
	            id='new_unclaimed_0'
	            class='txt sum-cems'
	            style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right;margin-right:10px;'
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
	                name='new_unclaimed_levy_0'
	                id='new_unclaimed_levy_0'
	                class='txt sum-levy'
	                value='0.00'
	                style='width:100px; min-width:100px; max-width:100px;border:transparent;text-align:right;margin-right:20px;'
	                readonly
	            />
	        </td>
	    </tr>";
}
	// $str .= "
	// <tr style='color:#000;'>
	//     <td style='padding:6px;text-align:left;font-size:13px'>Unclaimed</td>
	//     <td colspan='3'></td>
	// <td style='border-top:1px solid black'>";
	// if ($disabled != 'disabled')  {
	//   $str .="  ".fw_input('unclaimed', "type='text' class='txt' style='width:150px;max-width:150px;min-width:150px;border:transparent;text-align:right;'")." ";
	// }
	// $str .="</td>
	//     <td style='display:none;' colspan='2'></td>
	// </tr>";
	$totalCemsDisplay = ($data1['total_grossgambling_cems'] ?? 0) == 0 ? '' : number_format($data1['total_grossgambling_cems'], 2);
	$totalLevyDisplay = ($data1['total_levypayable'] ?? 0) == 0 ? '' : number_format($data1['total_levypayable'], 2);
	
	$str .= "<tr style='font-weight:bold;'>
	            <td style='padding:5px;text-align:left;'><b>TOTAL</b></td>
	            <td></td>
	            <td id='total_lic' style='text-align:right;padding:3px'>".$totallicDisplay."</td>
	            <td id='total_ops' style='text-align:right;padding:3px'>".$totalOpsDisplay."</td>
	            <td id='total_cash' style='text-align:right;padding:3px'>".number_format($totalCashDisplay, 2)."</td>
	            <td id='total_cems' style='text-align:right;padding:3px'>{$totalCemsDisplay}</td>
	            <td id='total_levy' style='text-align:right;padding:3px;'>{$totalLevyDisplay}</td>
	        </tr>
	    </tbody>
	    </table>
	</div><br>";

	$str .= "
		<div style='width:920px;margin:0 auto;font-size:13px;'>
		    
		</div>
		
		<br>
		<div id='errorMsg' style='width:920px;margin:0 auto;font-size:14px;color:red;text-align:left;display:none;'></div>
		<div style='width:920px;margin:0 auto;font-size:14px;line-height:1.6;'>
		    <label style='display:flex;align-items:flex-start;gap:8px;cursor:pointer;'>
		        <input type='checkbox' name='declaration' value='1' style='margin-top:4px;' $checkedAttr $disabled>
		        <span>I declare that the particulars in this return are true and correct and agree to the approved systems and approvals in place by MER.</span>
		    </label>
		</div>
		
		<br>
		
		<table border=0 style='width:920px;margin:0 auto;font-size:14px;'>
		<tbody>
		    <tr>
		        <td style='padding:5px;'>
		            <b>NAME:</b><br>
		            ".fw_input('sign_name', "type='text' class='txt' style='border:1px solid #000;' readonly $disabled",$value)."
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
					".fw_input(
					    'sign_date',
					    "type='date' class='txt' style='border:1px solid #000;' $disabled",
					    isset($data1['date']) 
					        ? date('Y-m-d', strtotime($data1['date'])) 
					        : date('Y-m-d')
					)."
		        </td>
		    </tr>
		</tbody>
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
		
		    let unclaimed = parseFloat(
		        input.value.replace(/,/g, '')
		    ) || 0;
		
		    let levy = (unclaimed * 10) / 100;
		
		    let levyField = null;
		
		    // CASE 1: existing rows → line0_unclaimed → line0_unclaimed_levy
		    if (input.id.includes('_unclaimed')) {
		        levyField = document.getElementById(input.id.replace('_unclaimed', '_unclaimed_levy'));
		    }
		
		    // CASE 2: new rows → new_unclaimed_0 → unclaimed_levy_0
		    if (!levyField && input.id.startsWith('new_unclaimed_')) {
		        let idx = input.id.split('_').pop();
		        levyField = document.getElementById('unclaimed_levy_' + idx);
		    }
		
		    if (levyField) {
		        levyField.value = levy.toLocaleString('en-US', {
		            minimumFractionDigits: 2,
		            maximumFractionDigits: 2
		        });
		    }
		}


    const levyPercent = $levyPercent/100;
	function calculateLevy(input, levyPercent) {
	
	    if (!input || !input.id) return;
	
	    const rowId = input.id.split('_').pop();
	
	    const val = parseFloat(
	        input.value.replace(/,/g, '').replace(/\s/g, '')
	    ) || 0;
	
	    const levyInputId = 'new_levy_' + rowId;
	    const levyInput = document.getElementById(levyInputId);
	
	    if (!levyInput) return;
	
	    const levyValue = (val * levyPercent) / 100;
	
	    levyInput.value = levyValue.toLocaleString('en-IN', { 
	        minimumFractionDigits: 2,
	        maximumFractionDigits: 2 
	    });
	}
	
	function recalcTotals() {
	    let totalLic = 0, totalOps = 0, totalCash = 0, totalCems = 0, totalLevy = 0;
	
		document.querySelectorAll('.sum-lic').forEach(input => {
	        totalLic += parseFloat(input.value.replace(/,/g,'').replace(/\s/g,'')) || 0;
	    });
	    
	    document.querySelectorAll('.sum-ops').forEach(input => {
	        totalOps += parseFloat(input.value.replace(/,/g,'').replace(/\s/g,'')) || 0;
	    });
	
	    document.querySelectorAll('.sum-cash').forEach(input => {
	        totalCash += parseFloat(input.value.replace(/,/g,'').replace(/\s/g,'')) || 0;
	    });
	    
	    document.querySelectorAll('.sum-cems').forEach(input => {
	        totalCems += parseFloat(input.value.replace(/,/g,'').replace(/\s/g,'')) || 0;
	    });
	
	    document.querySelectorAll('.sum-levy').forEach(input => {
	        totalLevy += parseFloat(input.value.replace(/,/g,'').replace(/\s/g,'')) || 0;
	    });
	
	    const fmt = n => n.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
	    document.getElementById('total_lic').textContent = totalLic.toLocaleString('en-US');
	    document.getElementById('total_ops').textContent = totalOps.toLocaleString('en-US');
	    document.getElementById('total_cash').textContent = fmt(totalCash);
	    document.getElementById('total_cems').textContent = fmt(totalCems);
	    document.getElementById('total_levy').textContent = fmt(totalLevy);
	}

	
	// Add/Remove dynamic rows
	document.addEventListener('DOMContentLoaded',function(){
			    const table = document.getElementById('declarationTable');
			    let rowCounter = 0;
			
			    table.addEventListener('click',function(e){
			        if(e.target.classList.contains('addRow')){
			            let row = e.target.closest('tr');
			            rowCounter++;
			
			            let newRow = document.createElement('tr');
			            newRow.innerHTML = '<td style=\"padding:5px;text-align:left;\">\
			                <input type=\"text\" class=\"txt\" style=\"width:100%;border:transparent;\" \
			                    name=\"new_name_'+rowCounter+'\" id=\"new_name_'+rowCounter+'\" />\
			            </td>\
			            <td>\
			                <input type=\"text\" class=\"txt sum-lic\" style=\"width:100%;border:transparent;text-align:right\" \
			                    name=\"new_lic_'+rowCounter+'\" id=\"new_lic_'+rowCounter+'\" \
			                    oninput=\"this.value=this.value.replace(/[^0-9]/g,\'\');recalcTotals();\" \
			                    onblur=\"validateLicOps('+rowCounter+'); if(this.value){this.value=parseInt(this.value.replace(/,/g,\'\'),10);}\">\
			            </td>\
			            <td>\
			                <input type=\"text\" class=\"txt sum-ops\" style=\"width:100%;border:transparent;text-align:right\" \
			                    name=\"new_ops_'+rowCounter+'\" id=\"new_ops_'+rowCounter+'\" \
			                    oninput=\"this.value=this.value.replace(/[^0-9]/g,\'\');recalcTotals();\" \
			                    onblur=\"validateLicOps('+rowCounter+'); if(this.value){this.value=parseInt(this.value.replace(/,/g,\'\'),10);}\">\
			            </td>\
			            <td>\
			                <input type=\"text\" class=\"txt sum-cash\" style=\"width:100%;border:transparent;text-align:right\" \
			                    name=\"new_cash_'+rowCounter+'\" id=\"new_cash_'+rowCounter+'\" \
			                    oninput=\"this.value=this.value.replace(/[^0-9]/g,\'\');recalcTotals();\" \
			                    onblur=\"if(this.value){this.value=parseInt(this.value.replace(/,/g,\'\'),10);}\">\
			            </td>\
			            <td>\
			                <input type=\"text\" class=\"txt sum-cems\" style=\"width:100%;border:transparent;text-align:right\" \
			                    name=\"new_cems_'+rowCounter+'\" id=\"new_cems_'+rowCounter+'\" \
			                    oninput=\"this.value=this.value.replace(/[^0-9.]/g,\'\');\
			                        let val=parseFloat(this.value.replace(/,/g,\'\'))||0;\
			                        document.getElementById(\\'new_levy_'+rowCounter+'\\').value=(val*levyPercent).toLocaleString(\\'en-US\\',{minimumFractionDigits:2,maximumFractionDigits:2});\
			                        recalcTotals();\" \
			                    onblur=\"if(this.value){this.value=parseFloat(this.value.replace(/,/g,\'\')).toLocaleString(\\'en-US\\',{minimumFractionDigits:2,maximumFractionDigits:2});}\">\
			            </td>\
			            <td>\
			                <input type=\"text\" class=\"txt sum-levy\" style=\"width:100%;border:transparent;text-align:right\" \
			                    name=\"new_levy_'+rowCounter+'\" id=\"new_levy_'+rowCounter+'\" readonly />\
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

    function validateLicOps(key) {
	    let lic = document.getElementById('new_lic_' + key);
	    let ops = document.getElementById('new_ops_' + key);
	    let errorDiv = document.getElementById('error_message');
	
	    let licVal = parseInt((lic.value || '0').replace(/,/g, ''), 10);
	    let opsVal = parseInt((ops.value || '0').replace(/,/g, ''), 10);
	
	    if (opsVal > licVal) {
	        errorDiv.innerText = 'Error: Operational equipment must be less than or equal to licensed equipment.';
	        ops.focus();
	    } else {
	        errorDiv.innerText = ''; 
	    }
	}
	
	function validateLics(key) {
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
	
	    for (let i = 0; i < 100; i++) {
	        let lic = document.getElementById('new_lic_' + i);
	        let ops = document.getElementById('new_ops_' + i);
	
	        if (lic && ops) {
	            let licVal = parseInt((lic.value || '0').replace(/,/g, ''), 10);
	            let opsVal = parseInt((ops.value || '0').replace(/,/g, ''), 10);
	
	            if (opsVal > licVal) {
	                errorLic.innerText =
	                    'Error: Operational equipment must be less than or equal to licensed equipment.';
	                ops.focus();
	                return false;
	            }
	        }
            
            let lic2 = document.getElementById('line'+ i + '_lic');
		    let ops2 = document.getElementById('line'+ i + '_ops');
		
		    if (lic2 && ops2) {
		        let licVal2 = parseInt((lic2.value || '0').replace(/,/g, ''), 10);
		        let opsVal2 = parseInt((ops2.value || '0').replace(/,/g, ''), 10);
		
		        if (opsVal2 > licVal2) {
		            errorLic.innerText = 'Error: Operational equipment must be less than or equal to licensed equipment.';
		            ops2.focus();
		            return false;
		        }
		    }
		}
	
	    var name = document.getElementsByName('sign_name')[0].value.trim();
	    var capacity = document.getElementsByName('sign_capacity')[0].value.trim();
	    var date = document.getElementsByName('sign_date')[0].value.trim();
	    var decEl = document.getElementsByName('declaration')[0];
		var checkbox = decEl ? decEl.checked : true;
	
	    var errorDec = document.getElementById('errorMsg');
	    errorDec.style.display = 'none';
	    errorDec.innerHTML = '';
	
	    var errors = [];
	
	    if (name === '') errors.push('Name is required');
	    if (capacity === '') errors.push('Capacity is required');
	    if (date === '') errors.push('Date is required');
	    if (!checkbox) errors.push('Declaration must be accepted');
	
	    if (errors.length > 0) {
	        errorDec.innerHTML = errors.join('<br>');
	        errorDec.style.display = 'block';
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
	
	    let opsDisplay = document.getElementById('new_ops_' + key + '_display');
	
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
	
	
	// GGR / CEMS Validation
	let cemsFields = document.querySelectorAll(\"input[name^='new_cems_']\");
	
	for (let i = 0; i < cemsFields.length; i++) {
	
	    let cems = cemsFields[i];
	
	    // Skip display fields
	    if (cems.name.includes('_display')) {
	        continue;
	    }
	
	    // Get index
	    let key = cems.id.replace('new_cems_', '');
	
	    let opsDisplay = document.getElementById('new_ops_' + key + '_display');
	
	    if (opsDisplay) {
	
	        let cemsVal = parseFloat(
	            (cems.value || '0').replace(/,/g, '')
	        ) || 0;
	
	        let opsVal = parseInt(
	            (opsDisplay.value || '0').replace(/,/g, ''),
	            10
	        ) || 0;
	
	        // If GGR entered then operational required
	        if (cemsVal > 0 && opsVal <= 0) {
	
	            return showError(
	                'Error: Operational equipment is required when GGR is entered.',
	                opsDisplay
	            );
	        }
	    }
	}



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
                'Error: CEMS/GGR amount must be greater than 0.',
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

    // Declaration Fields
    let nameField = document.getElementsByName('sign_name')[0];
    let capacityField = document.getElementsByName('sign_capacity')[0];
    let dateField = document.getElementsByName('sign_date')[0];
    let checkboxField = document.getElementsByName('declaration_display')[0];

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