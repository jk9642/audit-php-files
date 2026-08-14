<?php
// remittances_declarations.php

if ($dovar != "plumbee") dovarError();
$_POSTDATA = $_POST;
fw_output(popupBand("Compare","")); 
fw_output("<script>openPopup(300,200,850,380);</script>","script");

// --- Get DB record ---
$query = "selrec * from _pb_gambling_declarartions where linkedid='" . $_REQUEST['hid'] . "'";
$data  = getValueForPS($query);	

$remittancedata = "selrec * FROM _pb_remittancehead WHERE id='". $_REQUEST['hid'] ."' LIMIT 1"; 
$remittanceres = getValueForPS($remittancedata);

$levyPercentSP = getValueForPS("selrec txt1 from _pb_remittancehead where id='" . $_REQUEST['hid'] . "' and industry='Bookmaker (Sport)'" );

$levyPercentHR = getValueForPS("selrec txt1 from _pb_remittancehead where id='" . $_REQUEST['hid'] . "' and industry='Bookmaker (Horse Racing)'" );

$levyPercent = $levyPercentHR + $levyPercentSP;

// $levyPercent = getValueForPS("selrec txt1 from _pb_lookups where status='Active' and looktype='Gambling Industry' and lookname='BM'");

$fananceverify = getValueForPS("selrec txt1,txt2,paymentstatus,updatedby,updatedat from _pb_bank_receipts where recordtype='Levies Fee' and linkedto='_pb_remittancehead' and linkedid='". $_REQUEST['hid']."'");
	

$dsData=getValueForPS("selrec * from _pb_paymenttransactions where linkedid=?","s",$_REQUEST['hid']);
$onlineamout = $dsData['amount'];
$onlinepaydate = $dsData['createdatstamp'];

$unclaimedpercentage = "selrec * from _pb_lookups where status='Active' and looktype='Gambling Industry' and lookname='Bookmaker (Horse Racing)'";
$unclaimeddata       = getValueForPS($unclaimedpercentage);
$UnclaimedPercent     = floatval($unclaimeddata['unclaimed']);

// Prepare default values
$txt1_value = $fananceverify['txt1'];
$txt2_value = $fananceverify['txt2'];
$payment_status = $fananceverify['paymentstatus'];
$updatedby = $fananceverify['updatedby'];
$updatedat = $fananceverify['updatedat'];

$str = "";

if (!empty($data)) {	
$decQ = "selrec * from _pb_gambling_declarartions_lines 
         where linkedto='_pb_remittancehead' 
         and linkedid='".$_REQUEST['hid']."' 
         order by slno";

$decRows = PW_sql2rsPS($decQ);

$clearanceggr = (float)$data['unclaimedggr'];
$totalLevyPayable += $clearancelevy; 

$clearancelevy = ($clearanceggr * $UnclaimedPercent) / 100;

foreach ($decRows as $row) {
	printr($row);
    $ws = $row['wageringsystem'];
    $decGGR       = (float)$row[''];
    

    $decLevy = ($decGGR * $levyPercent)/100;
    $totalLevyPayable += $decLevy;

    $totalggrAndUnclaimed += $decGGR;
    
    
    $totaluncliamedggr += $clearanceggr;
    
    $levyDiff = round($sysLevy - $decLevy, 2);
    $clearancelevyDiff = round($clearancesystemlevy - $clearancelevy, 2);
    $totaldifflevy = $totalsystemLevy - $totalLevyPayable;
   
}

$totalunclaimed += $clearanceggr;

$totallevy  = ($totalggrAndUnclaimed * $levyPercent) / 100 + $clearancelevy;

$auditorggr = getValueForPS("selrec txt3,unclaimed from _pb_remittancehead where id='" . $_REQUEST['hid'] . "' and industry='BM'" );

$totalauditorggrunclaimed = $auditorggr['txt3'];

$auditorggrauditlevy = ($auditorggr['txt3'] * $levyPercent)/100;

$auditorunclaimedlevy = ($auditorggr['unclaimed'] * $UnclaimedPercent)/100;

$totalggrauditlevy = $auditorggrauditlevy + $auditorunclaimedlevy;

$totalauditorunclaimed = $auditorggr['unclaimed'];

$levyDiff = $totallevy - $totalggrauditlevy;



if (isset($_REQUEST["Verify"])) {

    $verify = $_REQUEST["Verify"];
    $hid    = $_REQUEST["hid"];

    if ($verify === "Yes") {
    	
	$totalauditorggrunclaimed = $auditorggr['txt3'];
	    
        if (empty($auditorggr['txt3']) || empty($auditorggr['unclaimed']) || $totalauditorggrunclaimed == 0) {

            $errorMsg = "Please enter the GGR and Unclaimed amounts";

        } else {
        	
        	$levyDiff =$totallevy - $totalggrauditlevy;
    
        $tablename = '_pb_remittancehead';
        $updHead = [
            "id"                   => $hid,
            "declaration_response" => "Verified",
            "difference_response"  => $diffstatusMesg,
            "declaration_at"       => date("Y-m-d H:i:s"),
            "declaration_by"       => $_SESSION["userid"],
            "txt1"                 => ($levyDiff > 0 ? "" : $levyDiff),
            "txt2"                 => $totalLevyPayableDecl,
            "systemggr"            => round($totalsystemggr, 2),
            "systemlevy"           => round($totalLevyPayableSys, 2)
        ];
        updateRecord($updHead, $tablename);

        $remHead = getValueForPS("selrec * FROM _pb_remittancehead WHERE id='$hid' LIMIT 1");

        $declId  = $remHead['id']; 
        if ($declId != "") {
            $tablename2 = '_pb_gambling_declarartions';
            $updDecl = [
                "linkedid"   => $declId,
                "systemggr"  => round($totalsystemggr, 2),
                "systemlevy" => round($totalLevyPayableSys, 2)
            ];
            
            updateRecord($updDecl, $tablename2);
        }
        $remittanceres = getValueForPS("selrec * FROM _pb_remittancehead WHERE id='$hid' LIMIT 1");
    }
    } elseif ($verify === "No") {

        fw_output("<script>
            parent.parent.frames['editf'].location.reload();
            hideObject('popf');
            hideObject('popfdiv');
            o=getObject('popf');
            o.src='blank.html';
            document.getElementById('LoaderGif').style.display='none';
        </script>", "script");
        exit;
    }
}
	
	
	$query = "selrec * from _pb_gambling_declarartions where linkedid='" . $_REQUEST['hid'] . "'";
	$data  = getValueForPS($query);	
	
	$remittancedata = "selrec * FROM _pb_remittancehead WHERE id='". $_REQUEST['hid'] ."' LIMIT 1"; 
	$remittanceres = getValueForPS($remittancedata);
	
	$levyspercentage = "selrec txt1 from _pb_lookups where status='Active' and looktype='Gambling Industry' and lookname='Tote'";
	$levysdata = getValueForPS($levyspercentage);
	$levyPercent = floatval($levysdata['txt1']);

    $totalUnclaimedDecl      = $unclaimedWinningDecl + $unclaimedCreditsDecl;
	$totalUnclaimedDiff      = $totalUnclaimedFlash - $totalUnclaimedDecl + $unclaimed;
	
    $underandlatepayment = PW_sql2rsPS(
        "selrec status,feetype from _pb_investigations where linkedid='" . $_REQUEST['hid'] . "'"
    );
    
    
    if ($underandlatepayment->num_rows > 0) {
        while ($row = mysqli_fetch_assoc($underandlatepayment)) {
            if ($row['status'] === 'Created') {
                if ($row['feetype'] === 'Under Payment Fee') {
                    $underPayment = 0;
                }
            }
        }
    }else{
    	if ($levyDiff < 0) {
	        $errorMsg1 = "Declared amount is less than the entered amount. Create an under payment.";
	    }
    }
	
    $str .= "
    <div class='container'>
    <table cellspacing='0' cellpadding='8'
           style='border-collapse:collapse;width:100%;margin:55px auto;
                  font-family:Arial,sans-serif;font-size:14px;
                  background:#fff;box-shadow:0 2px 6px rgba(0,0,0,0.15);
                  border-radius:8px;overflow:hidden;border:1px solid #ddd;'>";
	$str .= "
		<colgroup>
		    <col style=\"width:25%\">
		    <col style=\"width:25%\">
		    <col style=\"width:25%\">
		</colgroup>
		<thead>
		<tr>
		    <th colspan=\"1\" style=\"padding:10px;border:1px solid white;text-align:center;background:linear-gradient(90deg,#1e3c72,#2a5298);color:white;\">
		    </th>
		    
		    <th colspan=\"1\" style=\"padding:10px;border:1px solid white;text-align:center;background:linear-gradient(90deg,#1e3c72,#2a5298);color:white;\">
		        Declaration
		    </th>
		
		    <th colspan=\"1\" style=\"padding:10px;border:1px solid white;text-align:center;background:linear-gradient(90deg,#1e3c72,#2a5298);color:white;\">
		        Auditor
		    </th>
		    
		    <th colspan=\"1\" style=\"padding:10px;border:1px solid white;text-align:center;background:linear-gradient(90deg,#1e3c72,#2a5298);color:white;\">
		        Difference
		    </th>
		</tr>
		</thead>
		<tbody>";

	   $diffColor = ($levyDiff != 0)
    ? "background-color:#ffffff; color:#ff0000;"
    : "background-color:#ffffff; color:#28a745;";
	    $str .= "<tr style='border-bottom:1px solid #ddd;'>
	
		    <td style='padding:8px;text-align:left;'>
	           GGR
	        </td>
	        
	        <td style='padding:8px;text-align:right;background-color:#DAEBF2'>
	            ".number_format($totalggrAndUnclaimed, 2)."
	        </td>
	
	        <td style='padding:8px;text-align:right;background-color:#DAEBF2'>
	        ".number_format($totalauditorggrunclaimed, 2)."
	        </td>
	
	        <td style='padding:8px;text-align:right;' >
	            ".number_format($totalggrAndUnclaimed - $totalauditorggrunclaimed, 2)."
	        </td>
	
	    </tr>";
	    
	    $str .= "<tr style='border-bottom:1px solid #ddd;'>
	
		    <td style='padding:8px;text-align:left;'>
	            Unclaimed
	        </td>
	        
	        <td style='padding:8px;text-align:right;background-color:#DAEBF2'>
	            ".number_format($totalunclaimed,2)."
	        </td>
	
	        <td style='padding:8px;text-align:right;background-color:#DAEBF2'>
	        ".number_format($totalauditorunclaimed, 2)."
	        </td>
	
	        <td style='padding:8px;text-align:right;' >
	            ".number_format($totalunclaimed - $totalauditorunclaimed, 2)."
	        </td>
	
	    </tr>";
	    
	   $str .= "<tr style='border-bottom:1px solid #ddd;'>
	
		    <td style='padding:8px;text-align:left;'>
	            Levy Payable
	        </td>
	        
	        <td style='padding:8px;text-align:right;background-color:#DAEBF2'>
	            ".number_format($totallevy,2)."
	        </td>
	
	        <td style='padding:8px;text-align:right;background-color:#DAEBF2'>
	        ".number_format($totalggrauditlevy, 2)."
	        </td>
	
	        <td style='padding:8px;text-align:right;$diffColor' >
	            ".number_format($levyDiff,2)."
	        </td>
	
	    </tr>";

   //$diffColor = ($levyDiff != 0) 
   // ? "background-color:#ffffff; color:#ff0000;"
   // : "background-color:#ffffff; color:#28a745;";
    // $str .= "<tr style='border-top:2px solid #aaa;font-weight:bold;'>
    //             <td style='padding:8px;text-align:right;background-color:#DAEBF2'>".number_format($totalDecllevy,2)."</td>
    //             <td style='padding:8px;text-align:right;background-color:#B0DEED'>".number_format($totalLevyPayable,2)."</td>
    //             <td style='padding:8px;text-align:right;$diffColor'>".number_format($levyDiff,2)."</td>
    //          </tr>";


			$str .= "<table class='table' style='margin-top:-6%;margin-bottom:20px'>";

			// if (!empty($remittanceres['levies_amount'])) {
			//     $str .= "
			//         <tr class='info'>
			//             <td width='19%'>Declared Levy Amount :</td>
			//             <td width='44%' class='text-left'>
			//                 <div style='color:green;'><b>" . round($remittanceres['levies_amount'],2) . "</b></div>
			//             </td>
			//             <td width='13%'>Submited Date :</td>
			//             <td width='30%' class='text-left'>
			//                 <div style='color:green;'>
			//                     <b>" . (!empty($remittanceres['submitteddate']) 
			//                         ? date('d M Y', strtotime($remittanceres['submitteddate'])) 
			//                         : "") . "</b>
			//                 </div>
			//             </td>
			//         </tr>";
			// }
			
			if ($errorMsg1) {
			    $str .= "
			        <tr class='info'>
			             <td colspan='5'  style='font-weight:bold;'>
				            <div style='color:#FF0000;padding:8px;border-radius:4px;margin-bottom:10px;text-align:center;'>
						    <b>$errorMsg1</b>
						   </div>
				          </td>
			        </tr>";
			}
			// --- Then: Actual Received Amount and Verified details ---
			if (!empty($txt1_value)) {
			    $str .= "
			        <tr class='info'>
			            <td width='19%'>Actual Received Amount :</td>
			            <td width='44%' class='text-left'>
			                <div style='color:green;'><b>$txt1_value</b></div>
			            </td>
			            <td width='13%'>Credited Date :</td>
			            <td width='30%' class='text-left'>
			                <div style='color:green;'>
			                    <b>" . (!empty($txt2_value) ? date('d M Y', strtotime($txt2_value)) : "") . "</b>
			                </div>
			            </td>
			        </tr>";
			}
			
	        if (!empty($onlineamout)) {
			    $str .= "
			        <tr class='info'>
			            <td width='19%'>Amount Credited :</td>
			            <td width='44%' class='text-left'>
			                <div style='color:green;'><b>$onlineamout</b></div>
			            </td>
			            <td width='13%'>Credited On :</td>
			            <td width='30%' class='text-left'>
			                <div style='color:green;'>
			                    <b>" . (!empty($onlinepaydate) ? date('d M Y', strtotime($onlinepaydate)) : "") . "</b>
			                </div>
			            </td>
			        </tr>";
			}
			
			if (empty($onlineamout) && $payment_status === 'Success') {
			    $str .= "
			        <tr class='info'>
			            <td width='19%'>Verified By :</td>
			            <td width='44%' class='text-left'>
			                <div style='color:green;'><b>" . ($updatedby ?? "") . "</b></div>
			            </td>
			            <td width='20%'>Payment Verified On:</td>
			            <td width='30%' class='text-left'>
			                <div style='color:green;'>
			                    <b>" . (!empty($updatedat) ? date('d M Y H:i:s', strtotime($updatedat)) : "") . "</b>
			                </div>
			            </td>
			        </tr>";
			}

           	if(empty($onlineamout)){
				$str .= "<tr class='info'>
				            <td colspan='6' class='text-center' style='font-weight:bold; color:" . 
				                ($payment_status === 'Success' ? 'green' : 'red') . "; margin-bottom:10px; margin-top:20px;'>
				                " . 
				                ($payment_status === 'Not Verified' 
				                    ? "The payment is yet to be verified by the Finance Team."
				                    : "The Finance Team has verified the received payment.") . 
				            "
				            </td>
				         </tr>";
				         
           	}

			// --- Declaration response check ---
			if ($remittanceres['declaration_response'] == "Verified") {
			    $str .= "
			        <tr class='info'>
			            <td width='14%'>Verified By :</td>
			            <td width='44%' class='text-left'>
			                <div style='color:green;'><b>" . ($remittanceres['declaration_by'] ?? "") . "</b></div>
			            </td>
			            <td width='17%'>Verified At :</td>
			            <td width='30%' class='text-left'>
			                <div style='color:green;'>
			                    <b>" . (!empty($remittanceres['declaration_at']) 
			                        ? date('d M Y H:i:s', strtotime($remittanceres['declaration_at'])) 
			                        : "") . "</b>
			                </div>
			            </td>
			        </tr>
			        <tr class='info'>
			            <td colspan='6' class='text-center'>
			                <div style='color:green;text-align:center'><b>Details Verified</b></div>
			            </td>
			        </tr>";
			} else {
			    $str .= "
			        <tr class='info'>
			            <td colspan='6' class='text-center'>
			            ";
	            if(!empty($errorMsg)){
	            	
		            $str.="<div style='color:#FF0000;padding:8px;border-radius:4px;margin-bottom:10px;text-align:center;'>
					    <b>$errorMsg</b>
					</div>";
				
	            }

			    $str.="
			            <b>Do you want to complete the verification?</b><br><br>
			                " . formTagOpen('f1') .
			                    fw_input('Verify', "type='Submit' class='btn btn-sm btn-primary'", 'Yes') . '&nbsp;' .
			                    fw_input('Verify', "type='Submit' class='btn btn-sm btn-danger'", 'No') .
			                formTagClose() . "
			            </td>
			        </tr>";
			}

			
			$str .= "</table>";
			
			    $str .= "</table></div>";
			
			} else {
			    $str .= "
			    <div style='padding-top:100px;text-align:center;color:red;font-size:20px'>
			        No detail records found!
			    </div>";
			}

fw_output($str);

?>