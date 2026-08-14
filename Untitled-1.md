1.declaration inputs are not visible to the user to where the data has to enter. - done
2.table columns spaces of Wagering Systems and clear table view. -done
3.want space between the fields of name,capacity,date. -done
4.remove the Wagering System field from the forms. -done
5.change the calculation part of the tables of drop and fills. - done
6.Click to download the declaration excel file change to Click to download the Template in the upload form. -done
7.adding ggr and levy heading to the compare file change the popup view and display changes. -done
8.add the validation for the yes or no option to check the auditor submitted the data or not. -done
9.do not show the excel uploded file in the attachments untill the auditor submit the ggr and unclaimed amount. -done
10.prepare particular excel data to upload. -done
11.change the downloding template of casino. -done
12.adding validation for checking the excel file upload data before uploading. -done
13.attachement type name change declaration excel. - done
14.opetinal validation tables and slots. -done
15.Please enter the GGR and Unclaimed amounts in compare file. -done



1.declaration ui some chnages and adding mandaratory dot or star and adjust the input sizes and lables. -done
2.error message in properway way.- done
3.show the sussess msg and error msg at same place. -done
4.in submited status do not show the declaration and attachement delcaration excel. -done
5.if the auditor amount is less than the user anmout it dost create a under payment. added error msg -done
6.check the late payment date calculations. -done
7.refer and add the holidays calender.-done



1.show the unclaimed and levy in the compare file. -done
2clint view remove for submition and all not for the shortfall.-done
3.
  change the msg and declaration - audtior amout .
	under payment hint:(undeer line)
	there is an under payment  of 990.00 (including 10% penalty). -done

	late payment hint:
	Levy amount paid late. Payment date: May 07, 2026  -done

4.hide the compare file before entering the auditor ggr and unclaimed. -done


1.remove the brach from the bingo declaration table and add the trading name at top. -done
2.adding the validation to the declaration form.

1.add the validation for the header checking and change msg before upload functionality. -done
2.show the 0 in the fileds and allow 0 values to insert wagering system wise.
3.


13-05-2025:

1.add the validation to checking the operation when the user enterd ggr while update.-done
2.don not show the document to the auditor in the submtted.-done
3.try to add the dropdown in the Ro and ISO excel file. -done
4.add the drop down of 
  	0 - 5 LPM's
	6 - 20 LPM's
	40 LPM's
	in the iso,route,site. - route

5.doudt regarding the licenced value in the route,site,iso,..


1.route excel data are not maching in excel template we have the In meter,Out meter,Jackpots data is not have in the provided excel of RO Vukani.
2.bookmaker declaration excel template have these headers 
  HR - Original Stake,Winning Stake,Winnings.
  SB - Amount wagered,Winning bets paid.
  and we have header like Turnover,Take Out,Dividends.
3.tote declaration excel template headers Turnover/Sales,Cancelled/voided,Gross Takings and we have these Turnover,Take Out,Dividends.



1.The Route Excel data is not matching the Excel template. In the provided Excel template for RO Vukani, the headers In Meter, Out Meter, and Jackpots are missing.

2.The Bookmaker Declaration Excel template has the following headers:

HR – Original Stake, Winning Stake, Winnings
SB – Amount Wagered, Winning Bets Paid

However, in our file, the headers are Turnover, Take Out, and Dividends.

3.The Tote Declaration Excel template contains the headers Turnover/Sales, Cancelled/Voided, and Gross Takings. However, in our file, the headers are Turnover, Take Out, and Dividends.


1.add the dropdown in the route update function.
2.add the validation error msg in the by clicking the auditor accept button. - done



1.Bingo(levy 8% & unclaimed 10%):  In meter - Out meter - Jackpots = GGR
2.Casino(levy 5% & unclaimed 10%):
Tables:(Opening Float - Closing Float)+Credits+(Fills - Drop) = Cash & CEMS GGR
slots: In Meter - Out Meter - Jackpot = GGR
Sliding scale :     
	if (total > 15000000) {
        let slab = total - 15000000;
        sliding = (slab * 2.5) / 100;

    } else if (total > 10000000) {
        let slab = total - 10000000;
        sliding = (slab * 2.5) / 100;
    }
3.ISO,Route,Site( levy 10% & Clearance 10%): In Meter - Out Meter - Jackpot = GGR
4.Bookmaker:
HR (levy 6%) : payout - winningstake = GGR
SB,Other (levy 6.5%) : originalstake - payout =GGR
Unclaimed (6.5%)
5.Tote (levy 2.5% & uncalimed 6.5%) = Turnover

 

<td><input type=\"text\" class=\"txt sum-mach-lic\"
			    name=\"new_machlic_${rowCounter}\" id=\"new_machlic_${rowCounter}\"
			    style=\"width:80px;text-align:right;\"
			    oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();\"
			    onblur=\"validateLics('${rowCounter}')\"></td>
			
			<td><input type=\"text\" class=\"txt sum-mach-op\"
			    name=\"new_machop_${rowCounter}\" id=\"new_machop_${rowCounter}\"
			    style=\"width:80px;text-align:right;\"
			    oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();\"
			    onblur=\"validateLics('${rowCounter}')\"></td>
			
			<td><input type=\"text\" class=\"txt sum-site-lic\"
			    name=\"new_sitelic_${rowCounter}\" id=\"new_sitelic_${rowCounter}\"
			    style=\"width:80px;text-align:right;\"
			    oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();\"
			    onblur=\"validateLics('${rowCounter}')\"></td>
			
			<td><input type=\"text\" class=\"txt sum-site-op\"
			    name=\"new_siteop_${rowCounter}\" id=\"new_siteop_${rowCounter}\"
			    style=\"width:80px;text-align:right;\"
			    oninput=\"this.value=this.value.replace(/[^0-9]/g,'');recalcTotals();\"
			    onblur=\"validateLics('${rowCounter}')\"></td>
			
			<td><input type=\"text\" class=\"txt sum-in\"
			    name=\"new_in_meter_${rowCounter}\" id=\"new_in_meter_${rowCounter}\"
			    style=\"width:80px;text-align:right;\"
			    oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');recalcTotals();calculateCEMS(${rowCounter});\"
			    onblur=\"if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});recalcTotals();\"></td>
			
			<td><input type=\"text\" class=\"txt sum-out\"
			    name=\"new_out_meter_${rowCounter}\" id=\"new_out_meter_${rowCounter}\"
			    style=\"width:80px;text-align:right;\"
			    oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');recalcTotals();calculateCEMS(${rowCounter});\"
			    onblur=\"if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});recalcTotals();\"></td>
			
			<td><input type=\"text\" class=\"txt sum-jackpot\"
			    name=\"new_jackpot_${rowCounter}\" id=\"new_jackpot_${rowCounter}\"
			    style=\"width:80px;text-align:right;\"
			    oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');recalcTotals();calculateCEMS(${rowCounter});\"
			    onblur=\"if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});recalcTotals();\"></td>
			
			<td><input type=\"text\" class=\"txt sum-adj\"
			    name=\"new_adj_${rowCounter}\" id=\"new_adj_${rowCounter}\"
			    style=\"width:80px;text-align:right;\"
			    oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');recalcTotals();\"></td>
			
			<td><input type=\"text\" class=\"txt sum-cash\"
			    name=\"new_cash_${rowCounter}\" id=\"new_cash_${rowCounter}\"
			    style=\"width:80px;text-align:right;\"
			    oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');recalcTotals();\"
			    onblur=\"if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});recalcTotals();\"></td>
			
			<td><input type=\"text\" class=\"txt sum-cems\"
			    name=\"new_cems_${rowCounter}\" id=\"new_cems_${rowCounter}\"
			    style=\"width:80px;text-align:right;border:transparent;\"
			    readonly></td>
			
			<td><input type=\"text\" class=\"txt sum-levy\"
			    name=\"new_levy_${rowCounter}\" id=\"new_levy_${rowCounter}\"
			    style=\"width:80px;text-align:right;border:transparent;\"
			    readonly></td>


                			<td><input type=\"text\" class=\"txt sum-out\" \
							    name=\"new_out_meter_' + rowCounter + '\" id=\"new_out_meter_' + rowCounter + '\" \
							    style=\"width:80px;text-align:right;\" \
							    oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');recalcTotals();calculateCEMS('rowCounter');\" \
							    onblur=\"if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US',{minimumFractionDigits:2 \,maximumFractionDigits:2});recalcTotals();\"> \
							</td>\
							<td><input type=\"text\" class=\"txt sum-jackpot\" \
							    name=\"new_jackpot_' + rowCounter + '\" id=\"new_jackpot_' + rowCounter + '\" \
							    style=\"width:80px;text-align:right;\" \
							    oninput=\"this.value=this.value.replace(/[^0-9.]/g,'');recalcTotals();calculateCEMS('rowCounter');\" \
							    onblur=\"if(this.value)this.value=parseFloat(this.value.replace(/,/g,'')).toLocaleString('en-US',{minimumFractionDigits:2 \,maximumFractionDigits:2});recalcTotals();\"> \
							</td>\


		<td style='font-size:12px;padding:5px;text-align:left;width:150px; min-width:150px; max-width:150px;'>
            ".$wageringsystem."
            <input type='hidden' name='new_wageringsystem_{$index}' value='".$wageringsystem."' />
        </td>



		selrec entitycode,entityname,userid,entitytype,u.createdat,u.custrefno,email,dialcode,mobile,Consumption_Code ,licensetype from _pb_entity as u join _pb_certificates as c on c.custrefno=u.custrefno where (u.portstatus='Completed') and entitytype not in ('Customer') and Entitytype='Company Manager' order by Entitytype asc

		selrec entitycode,entityname,userid,entitytype,u.createdat,u.custrefno,email,dialcode,mobile,Consumption_Code ,licensetype from _pb_entity as u join _pb_certificates as c on c.custrefno=u.custrefno where (u.portstatus='Completed') and entitytype not in ('Customer') and Consumption_Code in ('BM','ISO-40','RO','Site-5') order by Entitytype asc


	Ticket:	TKT100228 
	Date: 26-05-2026
	Ticket brief : Return Bo posting issue

	Ticket: TKT100227
	Date: 29-04-2026
	Ticket brief : 26CORPGRBO100269 Unpost it

	Ticket: TKT100226
	Date: 22-04-2026
	Ticket brief : Margin setting

	108173.94 + 638+ 41542.08 + 1300

	1. need clarification from abhilash regarding the HR fromula and add each wagering system it has to show the unclaimed.

    2.change the ggr calculation it has to calculated by the winnings(6%).
	3.tote ggr has to calculated by the gross taking 2.5%.
    4.ui changes in the route,site,iso.

	
	selrec trading_Name from _pb_certificates where Consumption_Code in ('BM') and status='Active' and custrefno='HNM001'


	1.

	$industry1 = $_SESSION['headds']['industry'];
$industryArr = array_filter(array_map('trim', explode(',', $industry1)));

	printr(count($industryArr));
if ($_POST['xsubmit'] != "") {

    $industrytype = explode("::", $_POST['txc_industry']);

    $licencecateg = $industrytype[0];

    list($redirectform_pgid) = explode("::", $_POST['txc_industry']);

    if ($redirectform_pgid == "") {
        $Error .= "<div class='alert alert-danger'><li>Please Select any Industry Type.</li></div><br>";
        exit($Error);
    }

    fw_output("<br><div class='container text-center' id='LoaderGif'><div class='text-center' id='HideLoader'><img src='LoaderIcon.gif' width='50px' height='50px'><br>Loading.....</div></div>");

    $consumptioncode = getValueForPS(
        "selrec Consumption_Code
         from _pb_certificates
         where status='Active'
         and consumption_code='".$redirectform_pgid."'
         group by Consumption_Code"
    );

    redirectURL(
        "do.php?" . pw_enc(
            "pw=Fw_listedit.php&rty=addrec&pgid=_pb_levy_submition&rq1=".$consumptioncode."&rq2=".$_SESSION['user_custrefno']
        )
    );
    ?>
    <script>
        document.getElementById("LoaderGif").style.display='none';
    </script>
    <?php
}

if (count($industryArr) > 1) {

    list($applicationform) = explode("::", $_POST['txc_industry']);

    $categcombo = sql2Combo(
        "selrec Consumption_Code,Consumption_Code
         from _pb_certificates
         where consumption_code in ('Casino','Bingo','BM','Tote','ISO','Route','Site')
         and industry='Gambling'
         group by Consumption_Code",
        "txc_industry",
        $applicationform
    );

    fw_output(formTagOpen("", "", "", "", ""));

    fw_output(
        displayInfo(
            "Industry",
            "<div style='padding:5px;'>
                <table style='width:100%;'>
                    <tr>
                        <td>Industry Type:</td>
                        <td>".$categcombo."</td>
                        <td>".
                            fw_input(
                                "xsubmit",
                                "type=submit class='btn btn-xs btn-info' onclick=\"showProgress('Processing data please wait',0)\"",
                                "Submit"
                            ).
                        "</td>
                    </tr>
                </table>
            </div>"
        )
    );

    fw_output(formTagClose());

} else {
    $singleIndustry = trim($industryArr[0]);

    $consumptioncode = getValueForPS(
        "selrec Consumption_Code
         from _pb_certificates
         where status='Active'
         and consumption_code='".$singleIndustry."'
         group by Consumption_Code"
    );

    redirectURL(
        "do.php?" . pw_enc(
            "pw=Fw_listedit.php&rty=addrec&pgid=_pb_levy_submition&rq1=".$consumptioncode."&rq2=".$_SESSION['user_custrefno']
        )
    );
}

selrec consumption_Code from _pb_certificates where custrefno='CUS_104293' and industry='Gambling' group by Consumption_Code


1.operationals should not alow to insert if the value is more than the licened and change the download file names. -completed
2.working on the unclaimed calculation in casino and sliding scale calculations. - completed need to take clarity from abhilash
3.raise invoise mail template data in the mail. - completed
4.

selrec txt1
    from _pb_mer_installedsystems
    where systemtype in ('Wagering System','Wagering record keeping software','Wagering Device','Central monitoring system for limited pay-out machines','Monitoring and control systems for gaming equipment')
    and Category='Casino'
    and status='Active'
    and licencenumber='9-2-1-20322'


	selrec * from _pb_gambling_declarartions_lines where linkedid='1000002632_j3oo49'

	1.bookmaker declaration insert and update completed - done
	2.need to store the bookmaker based branch licence number in the lines table 
	3.need to check the compare file


selrec * from _pb_certificates where Consumption_Code in ('BM') and status='Active' and custrefno='HNM001'

selrec Licence_No,trading_Name  from _pb_certificates where Consumption_Code in ('BM') and status='Active' and custrefno='HNM001'


if($_POSTDATA['industry'] == 'BM'){

	$headData = getValueForPS("
        selrec * 
        from _pb_remittancehead 
        where id='" . $_REQUEST['hid'] . "'
    ");
	
    $custrefno = $headData['custrefno'];
    
	$branchdropdown = PW_sql2rsPS("selrec Licence_No from _pb_certificates where Consumption_Code in ('BM') and status='Active' and custrefno='".$custrefno."'");
	$Licence_No_List = [];
	
	foreach ($branchdropdown as $row){
	    $Licence_No_List[] = trim($row['Licence_No']);
	}


	$filePath = $_SESSION['user_uploadedfile'];
	
	
	    
	if (!file_exists($filePath)) {
	    fw_output("<b style='color:red;'>Uploaded file not found.</b>");
	    return;	
	}
	include_once("mer_declaration_excel_mod_utils.php");
	$reader       = loadExcelFile($filePath);
	$sheetNameArr = getSheetNames($reader);
	$sheetData    = extractSheetData($reader, $sheetNameArr[0]);

	if (empty($sheetData)) {
	    fw_output("<b style='color:red;'>Excel file is empty.</b>");
	    return;
	}
	
	$excelHeaders = $sheetData[0];
	// Normalize headers
	$normalizedExcelHeaders = [];
	foreach ($excelHeaders as $h) {
	    $normalizedExcelHeaders[] = strtolower(str_replace(' ', '', trim($h)));
	}
	

	$requiredHeaders = [
	    0 => 'licencenumber',
	    1 => 'wageringsystem',
	    2 => 'type',
	    3 => 'originalstake',
	    4 => 'winningstake',
	    5 => 'winning',
	];
	
	$headerIndexMap = array_flip($normalizedExcelHeaders);
	
	$missingData = [];
	
foreach ($sheetData as $r => $row) {

    // Skip header row
    if ($r == 0) {
        continue;
    }
	    $missingCols = [];
		foreach ($requiredHeaders as $index => $colName) {
		
		    $headerKey = strtolower(str_replace(' ', '', trim($colName)));
		
		    if (!isset($headerIndexMap[$headerKey])) {
		        $missingCols[] = $colName;
		        continue;
		    }
		
		    $colIndex = $headerIndexMap[$headerKey];
		
		    $value = isset($row[$colIndex]) 
		                ? trim((string)$row[$colIndex]) 
		                : "";
		
		    if ($value === "") {
		        $missingCols[] = $colName;
		    }
		}
	
	    if (!empty($missingCols)) {
	        $missingData[] = [
	            'row' => $r + 1,
	            'missing_columns' => $missingCols
	        ];
	    }
	    
	    if(empty($missingCols)){
		$licIndex = $headerIndexMap['licencenumber'] ?? 0;
		
		$excelLicence = isset($row[$licIndex]) 
		    ? strtoupper(trim(preg_replace('/\s+/', '', $row[$licIndex])))
		    : '';
		
		$Licence_No_List_clean = array_map(function($v){
		    return strtoupper(trim(preg_replace('/\s+/', '', $v)));
		}, $Licence_No_List);
		
		if (!in_array($excelLicence, $Licence_No_List_clean)) {
	        
				fw_output("
				    <div style='margin-left:10px; background-color:#FFB8B8; color:#750000; padding:10px; border-radius:5px;'>
				        <b>
				            Invalid Licence Number in Excel<br>
				            Excel Value: <span style='color:red;'>$excelLicence</span><br>
				            Expected Values: <span style='color:green;'>" . implode(", ", $Licence_No_List) . "</span><br><br>
				            Please check and re-upload the correct file.
				        </b>
				    </div>
				");
				return;
	        }
	    }
	}

$firstRow = $sheetData[1]; 

	$checkIndexes = [
	    7 => "Unclaimed"
	];
	
	$missingCols = [];
	
	foreach ($checkIndexes as $index => $colName) {
	
	    $unclaimedKey = strtolower(str_replace(' ', '', 'Unclaimed'));

		if (isset($headerIndexMap[$unclaimedKey])) {
		    $colIndex = $headerIndexMap[$unclaimedKey];
		    $value = isset($firstRow[$colIndex]) ? trim($firstRow[$colIndex]) : "";
		} else {
		    $value = "";
		}
	
	    if ($value === "" || $value === null) {
	        $missingCols[] = $colName;
	    }
	}
	
	if (!empty($missingCols)) {
	
	    fw_output("
	        <div style='margin-left:10px; background-color:#FFB8B8; color:#750000; padding:10px; border-radius:5px;'>
	            <b>
	                First row has missing values in columns:<br>
	                " . implode(", ", $missingCols) . "<br><br>
	                Please fill the data and re-upload the Excel file.
	            </b>
	        </div>
	    ");
	
	    return;
	}
    
	if (!empty($missingData)) {
	
	    $colsList = [];
	
	    foreach ($missingData as $data) {
	        foreach ($data['missing_columns'] as $col) {
	            $colsList[] = $col;
	        }
	    }

	    // Remove duplicates (important if multiple rows have same missing column)
	    $colsList = array_unique($colsList);
	
	    fw_output("
	        <div style='margin-left:10px; background-color:#FFB8B8; color:#750000; padding:10px; border-radius:5px;'>
	            <b>
	                Some columns have no data:<br>
	                " . implode(", ", $colsList) . "<br><br>
	                Please fill the data and re-upload the Excel file.
	            </b>
	        </div>
	    ");
	    
	    return;
	}
	

	
}

1.change the success message to submitted to the saved - done
2.change the error msg of the wagering system and operational will uploading the excel. - done
3.change the eft payment date picker has to show only perticular quater months dates.(need clarification)
4.change the color of the payment status is sussess. - levy submition. - done
5.remove the aplication no in the banck recepts and related to the applicante. - done
6.rename the finance referal date to 'verified date'. -done
7.change the under/late payment full edit form details. -done
8.get the invoice number invoice function perameters. - done
9.change the licence numbers to the text and show multiple licence numbers in the (,) seperated. change the place of showing the custrefno and licence number.


10.test the financial year change in the user profile and afs aprovel page in audit.

audit review points(22-06-2026)
1.BM horce racing,sportsbetting,unclaimed,other validation condition. || $recordds['unclaimed']=='0.00' it has to allow the amount is more than 0 than it has to all if any one of those .
2.check the value of actual amount is not same as declearation levy amount. 
3.compare file auditot ggr amount re-calculation- discusing
4.for the invice it has to forword to the ceo or not - descusing 

chartofacounts 
asserts - any thing that used to get revenu
liability - 
shareholder equeality -
revenue  - wich will sell
expeance -- buy 

price & loss - asserts == liability of balace sheet item 

segment - subsity or cost center or product -> pant&mschinary  pay

and description like '%Vukani%'

<!-- dev -->

selrec Licence_No,Trading_Name,custrefno,Business_Reg, Consumption_Code,Description,Id_number, Status,Remarks_1,LPM_Site_A,LPM_ISO from _pb_certificates where Industry='Gambling' and Consumption_Code like 'Site%' and status='Active'

selrec custrefno,Business_Reg, Consumption_Code,Description,Id_number, Status,Remarks_1,LPM_Site_A,LPM_ISO from _pb_certificates where Industry='Gambling' and Consumption_Code like 'ISO%' and status='Active'

selrec Licence_No,Trading_Name,custrefno,Business_Reg, Consumption_Code,Description,Id_number, Status,Remarks_1,LPM_Site_A,LPM_ISO from _pb_certificates where Industry='Gambling' and Consumption_Code like 'ISO%'  and status='Active'

<!-- route -->
$sitedataoflicence1 = getValueForPS("selrec COUNT(LPM_Site_A) from _pb_certificates where Industry='Gambling' and Consumption_Code like 'Site%' and description like '%Vukani%' and LPM_Site_A IS NOT NULL and TRIM(LPM_Site_A) <> ''");
	
$sitedataoflicence = PW_sql2rsPS("selrec LPM_Site_A from _pb_certificates where Industry='Gambling' and Consumption_Code like 'Site%' and description like '%Vukani%' and LPM_Site_A IS NOT NULL and TRIM(LPM_Site_A) <> ''");


<!-- uat -->
selrec Old_Account,Business_Type, Business_Reg, Consumption_Code,Description,Id_number, Status,Remarks_1,LPM_Site_A,LPM_Site_B,LPM_ISO from mer1_certificates where Industry='G' and Consumption_Code like 'SIte%' and description like '%Vukani%' 

selrec Old_Account,Business_Type, Business_Reg, Consumption_Code,Description,Id_number, Status,Remarks_1,LPM_Site_A,LPM_Site_B,LPM_ISO from mer1_certificates where Industry='G' and Consumption_Code like 'ISO%'

1.change the login of showing the route of the machine licenced (0-5 total value) and site licenced (count of sites of these).
2.change only show the 40 lpm values for the ISO.
3.Edgest the table and icon in the declaration and operation,licenced sizes and fields sizes of inmeter,outmeter,jackpot fields.

1excel upload of BM - work

pending:
need confomation from abhilash regarding the site levy proceess is their or not.
pending with quaterly review system compare file.
route and ISO displaying the machines and site licenced and details name in the declarations.
pending with minner isuess in the uat.



			<td style='padding:5px;text-align:left;'>
			
			    <select 
			        name='{$keyPrefix}_dropdown'
			        id='{$keyPrefix}_dropdown'
			        style='width:100px!important;font-size:12px' $disabled
			        onchange=\"document.getElementById('{$keyPrefix}_name').value=this.value;\">
					
					<!-- Commented this by Abhilash since for ISO the number of machines will be 40 -->
					<!--
			        <option value=\"0 - 5 LPM's\" ".($name == "0 - 5 LPM's" ? "selected" : "").">
			          0 - 5 LPM's
			        </option>
			
			        <option value=\"6 - 20 LPM's\" ".($name == "6 - 20 LPM's" ? "selected" : "").">
			            6 - 20 LPM's
			        </option>
					-->
					
			        <option value=\"40 LPM's\" ".($name == "40 LPM's" ? "selected" : "").">
			            40 LPM's
			        </option>
			
			    </select>
				
			    <input type='hidden'
			        name='{$keyPrefix}_name'
			        id='{$keyPrefix}_name'
			         value='".htmlspecialchars($name, ENT_QUOTES)."' />
			
			</td>


bamk credit / debit tarasaction
- electronic formate

un-reconsaild transations


selrec * from _pb_lookups where createdat>='2026-02-06' and createdby='jagadeeshmer'
delrec from _pb_lookups where createdat>='2026-02-06' and createdby='jagadeeshmer' and looktype='Holiday Calendar'


[hourseracing] [GT] 0 OR [sportsbetting] [GT] 0 OR [other] [GT] 0 :: Please enter a value for at least one of the following categories: Horse Racing, Sports Betting, or Other.

[hourseracing] [LE] 0 AND [sportsbetting] [LE] 0 AND [other] [LE] 0 :: Please enter a value for at least one of the following categories: Horse Racing, Sports Betting, or Other.


('[hourseracing]' [LE] 0 or '[hourseracing]' [EE] '') AND ([sportsbetting] [LE] 0 or '[sportsbetting]' [EE] '') AND ([other] [LE] 0 or '[other]' [EE] '') :: Please enter a value for at least one of the following categories: Horse Racing, Sports Betting, or Other.

1 [EE] 1 AND ('[hourseracing]' [LE] 0 or '[hourseracing]' [EE] '') AND ([sportsbetting] [LE] 0 or '[sportsbetting]' [EE] '') AND ([other] [LE] 0 or '[other]' [EE] '') :: Please enter a value for at least one of the following categories: Horse Racing, Sports Betting, or Other.


Audit Module Reports Discussed Points

Remitance Report
1.Filter(Quarter , licence no, Cust ref No, industry).
2.remove the From Date,To Date
3.show the under payment amount 
  levy Under Payment, quataly Under Payment,levy late Payment, quataly Late Payment.

DashBord For the Levy process and Quataly review

AFS 
1.AFS Report
2.AFS Extention



SELREC licensenumber,industry,id,monthyear,total_taxtopay,total_taxableamount,total_excessliability,total_payout,total_winningstake,total_originalstake,paymentmode,levies_amount,systemggr,systemlevy,custrefno,tradingname,licensetype,txt1,txt2,wageringsystem FROM _pb_remittancehead WHERE recordtype='Remittances Upload' and 1=1 AND DATE(recorddate) >= '2026-07-01' AND DATE(recorddate) <= '2026-07-06'

selrec quarter,licensenumber,industry from _pb_remittancehead where recordtype='Quaterly Audit' and recordtype = 'Quaterly Audit Lines' 

recordtype in ('Remittance Penalty Fee','Levies Fee')

selrec r.licensenumber,r.industry,r.id,r.monthyear,r.total_taxtopay,r.total_taxableamount,r.total_excessliability,r.total_payout,r.total_winningstake,r.total_originalstake,r.paymentmode,r.levies_amount, r.systemggr,r.systemlevy,r.custrefno,r.tradingname,r.licensetype,r.txt1,r.txt2,r.wageringsystem,ql.quarter
FROM _pb_remittancehead r
LEFT JOIN _pb_remittancehead q
    ON q.licensenumber = r.licensenumber
   AND q.recordtype = 'Quaterly Audit'
LEFT JOIN _pb_remittancehead ql
    ON ql.linkedid = q.id
   AND ql.recordtype = 'Quaterly Audit Lines'
WHERE r.recordtype = 'Remittances Upload'
$whereClause
GROUP BY r.id;


	$sql = "
	    SELREC licensenumber,industry,id,monthyear,total_taxtopay,total_taxableamount,total_excessliability,total_payout,total_winningstake,total_originalstake,paymentmode,levies_amount,systemggr,systemlevy,custrefno,tradingname,licensetype,txt1,txt2,wageringsystem FROM _pb_remittancehead WHERE $whereClause";


		selrec * from _pb_pagelinks where linktype in ('Drop Down','List Edit Link','Separator') and status='Active' and role in ('360 Report','Accept application','Account Master','Accounts Master Finance','Ad-Hoc Inspections Board','Ad-Hoc Inspections CEO','Ad-Hoc Inspections EM','Ad-Hoc Inspections Inspector','Ad-Hoc Inspections Manager','Admin','Amendment Applications','Amendment Applications Widgets','Applicant Sole View Objection Widget','Applicant View Objection Widget','Application for Re-Investigation','Application for Re-Investigation Widgets','Application Remarks','Applications (Executive Manager)','Applications (Executive Manager) Widgets','Applications (Inspector)','Applications (Inspector) Widgets','Applications (Inspectorate Manager)','Applications (Inspectorate Manager) Widgets','Applications (Police) Widgets','Applications (Tribal Authority) Widgets','Applications For Approval','Applications For Approval Widgets','Applications for Investigation','Applications for Investigation (investigator)','Applications for Investigation (investigator) Widgets','Applications for Investigation Investigator','Applications for Investigation Widgets','Applications for Licensing Officer','Applications Municipality','Applications Police','Applications Submitted','Applications Submitted Widgets','Applications Tribal Authority','Applications(Municipality) Widgets','Applications_Approval_Lines_Attachments_Readonnly','Applications_For_Approval_Approve','Applications_For_Approval_Attachments','Applications_For_Approval_Certificate','Applications_For_Approval_Comments','Applications_For_Approval_Issue_Licence','Applications_For_Approval_Reject','Applications_For_Approval_Scheduled_Investigations','Applications_For_Approval_Schedule_Investigation','Applications_For_Approval_Schedule_Re-Investigation','Applications_For_Approval_Sent_for_Re-Investigation','Applications_For_Approval_Sent_to_MANCO','Applications_For_Approval_Terms','Applications_for_Investigation_Accept','Applications_for_Investigation_Attach','Applications_for_Investigation_Attachments','Applications_for_Investigation_Comments','Applications_for_Investigation_Desktop_Evaluation','Applications_for_Investigation_Investigator_Attach','Applications_for_Investigation_Investigator_Attachments','Applications_for_Investigation_Investigator_Investigations','Applications_for_Investigation_Investigator_Submit_to_Manager','Applications_for_Investigation_Reject','Applications_for_Investigation_Scheduled_Investigations','Applications_for_Investigation_Schedule_Investigation','Applications_for_Investigation_Schedule_Re-Investigation','Applications_for_Investigation_Shortfall','Applications_Municipality_Attach','Applications_Municipality_Attachments','Applications_Municipality_Submit_Report','Applications_Police_Attach','Applications_Police_Attachments','Applications_Police_Submit_Report','Applications_Submitted_Attach','Applications_Submitted_Attachments','Applications_Submitted_Comments','Applications_Submitted_Declarations','Applications_Submitted_Notify_Departments','Applications_Submitted_Objections','Applications_Submitted_Shortfall','Applications_Submitted_Verify','Applications_Tribal_Authority_Attach','Applications_Tribal_Authority_Attachments','Applications_Tribal_Authority_Submit_Report','Appointment of Manager','Appointment_of_Manager_Attach','Appointment_of_Manager_Attachments','Appointment_of_Manager_Declaration_by_License_Holder','Appointment_of_Manager_Declaration_by_Manager','Appointment_of_Manager_Submit','Approve Application','Approved LOCS','Approved LOCS Applicant','Approved_Locs_Revoke','Assign Investigator','Assign Investigator Licensing Manager','Audit Executive Manager','Audit Manager','Audit Planning','Audit Reports','Auditor','Audit_Dashboard','Audit_Finance_Approve','Audit_Finance_Record_Widgets','Audit_Finance_Shortfall','Audit_Remittances_Upload','Audit_Review_System','audit_review_system_manager','Bizybee Dashbord','Board Committee Approval','Board_Committee_Approval_Approve','Board_Committee_Approval_Attachments','Board_Committee_Approval_Board_Members_Comments','Board_Committee_Approval_Comments','Board_Committee_Approval_Reject','Board_Committee_Approval_Shortfall','Build_form','Business Approval MER','Business Registration','Business Registration Child Forms','Business Registration MER','Business Registration MER Widgets','Business Registration Sole','Business Registration Sole Widgets','Business Registration Widgets','Business Rejection MER','Business Shortfall MER','Business_Registration_Attach','Business_Registration_Attachments','Business_Registration_Comments','Business_Registration_MER_Approve','Business_Registration_MER_Attach','Business_Registration_MER_Attachments','Business_Registration_MER_Comments','Business_Registration_MER_Reject','Business_Registration_MER_Shortfall','Business_Registration_Sole_Attach','Business_Registration_Sole_Attachments','Business_Registration_Sole_Comments','Business_Registration_Sole_Submit','Business_Registration_Submit','CIPC Validation','Colab','Colab Document Customer','Combined Risk Register','Complaints and Disputes','Complaints and Disputes Board','Complaints and Disputes Board Widgets','Complaints and Disputes CEO','Complaints and Disputes CEO Widgets','Complaints and Disputes EM','Complaints and Disputes EM Widgets','Complaints and Disputes Finance','Complaints and Disputes Forward to EM Button','Complaints and Disputes Inspector','Complaints and Disputes Inspector Widgets','Complaints and Disputes IT','Complaints and Disputes IT Widgets','Complaints and Disputes Manager','Complaints and Disputes Manager Widgets','Complaints and Disputes Resolve Button','Complaints and Disputes SAPS Widgets','Complaints and Disputes Widgets','Compliance','Compliance Checklist Types','Compliance Checklists','Compliance Inspections Planning','compliance Inspections Planning Inspector','Compliance Reports','Compliance_Checklist_Types_Checklist','Dashboard_Compliance','COM_Raise_Objection','Consent Application Widgets','Consultant','Consultant Applications','Consultant Applications Widgets','Consultant Mapping','Consultant Mapping Approval','Consultant Mapping Approval Widgets','Consultant Mapping For Consultant','Consultant Mapping Widgets','Consultant Registration Sole','Consultant Registration Widgets','Consultant_Applications_Approve','Consultant_Applications_Attach','Consultant_Applications_Attachments','Consultant_Applications_Comments','Consultant_Applications_Reject','Consultant_Applications_Shortfall','Consultant_Applications_Verify','Consultant_Employees','Consultant_Employee_Activate_Comment','Consultant_Employee_Activate_Mer','Consultant_Employee_Activate_Widgets','Consultant_Employee_Creation','Consultant_Employee_Requests','Consultant_Employee_Widgets','Consultant_Mapping_Attach','Consultant_Mapping_Attachments','Consultant_Mapping_Comments','Consultant_Mapping_Submit','Consultant_Mapping_Terminate','Consultant_Registration_Submit','Consultant_Terminate_Approve','Consultant_Terminate_App_Approve','Consultant_Terminate_App_Shortfall','Consultant_Terminate_Reject','Consultant_Terminate_Shortfall','Consultant_Terminate_submit','Consultant_Terminate_Verify','Consultant_Teminate_widgets','Critical Data Corrections','Customer Financial Year','Customer Mapping','Customer Mapping for Customer','Customer Mapping Widgets','Customers','Customer_Mapping_Attach','Customer_Mapping_Attachments','Customer_Mapping_Comments','Customer_Mapping_Submit','Customer_Mapping_Terminate','Customer_Terminate_submit','Customer_Terminate_widgets','Dashboard_Complaints','Distribution Applications','Distribution Applications Widgets','Distribution Sub Application','Employee Amendment Application','Employee Amendment Widgets','Employee Licence Application','Employee Licence Application Head','Employee Licence Application Sole','Employee Licence Application Sole Head','Employee Licence Approval','Employee Licence Investigation','Employee Licence MER','Employee Licence Submission','Employee Renewal Applications','Employee Renewal Applications For Approval','Employees for Investigation(Investigator) Widgets','Employee_Licence_MER_Approve','Employee_Licence_MER_Attachments','Employee_Licence_MER_Declaration_by_Licence_Holder','Employee_Licence_MER_Declaration_by_Manager','Employee_Licence_MER_Reject','Employee_Licence_MER_Shortfall','Employee_Licence_MER_Verify','Employment Terminations','Employment Terminations widgets','Equipment Applications','Equipment Applications (Submitted)','Equipment Applications Widget','Equipment Revoke Applications','Equipment Revoke Applications Widgets','Excel Upload','Expiring Attachment Upload','Expiring_Attachment_Upload_Attach','Fees','Finance Payments','Finance_Records_Upload_Audit','Finrec_Extension','Finrec_Extension_Audit','Finrec_Extension_Audit_Shortfall','Finrec_Extension_Audit_Verify','Finrec_Extension_Audit_Widgets','Finrec_Extension_Reject','Finrec_Extension_Submit','Flags','Flags Admin','Gambling Finance Report','Gambling_Finance_Report_Attach','Gambling_Finance_Report_Attachments','Gambling_Finance_Report_Submit','Gambling_Finance_Report_Widgets','Initiate Re-Investigation','Inspection Planning (EM)','Inspection Planning (IM)','Inspection Planning (Inspector)','Installation/Conversion/Move','Installations/Conversions/Moves','Installations/Conversions/Moves Widgets','Invesigation_Lines_Investigator','Investigation Checklist Investigator','Investigations_Calendar','Investigations_Readonly','Investigator Applications','Investigator Attachments','Investigator Attachments Readonly','Invoice Details','Journal Entry','Journal Posting','Key Employee Licence','Key_Employee_Licence_Attach','Key_Employee_Licence_Attachments','Key_Employee_Licence_Submit','Layout-2','Letter of Certificate','Letter_of_Certificate_Attach','Licence Applications CEO','Licence Applications CEO Widgets','Licence Certificates','Licence Certificates Print','Licence Certificates User','Licence Employee Creation','Licence Removal','Licence Renewal','Licence Search','Licences Expiry Report MER','Licencing Investigations MER Officer','License Employees','License Employees Sole','License Investigation Scheduling','License Issued Employees','Licensing Officer Investigation','Licensing Officer Investigation Widgets','Licensing Reports','Licensing_Dashboard','LIC_Applications For Approval','LIC_Applications for Investigation','LIC_Appointment_of_Manager','LIC_Appointment_of_Manager_Widgets','LIC_APP_Expiring_Attachment','LIC_Company_Registration','LIC_Employee_License','LIC_Employee_License_approve','LIC_Employee_License_Reject','LIC_Employee_License_shortfall','LIC_Employee_License_Widgets','LIC_Key_Employee_License','LIC_Key_Employee_License_Widgets','LIC_Liquor Applications CEO','LIC_LIQ_Application_Approval','LIC_LIQ_Application_MANCO','LIC_LIQ_Application_Verify','LIC_LIQ_Board_Approval','LIC_LIQ_Board_Committee_Approval','LIC_LIQ_Municipality_Review','LIC_LIQ_Police_Review','LIC_LIQ_TribalAuth_Review','LIC_Masters_Customers','LIC_National_Employee_License','LIC_National_Employee_License_Widgets','LIC_NEW_Business Registration Approval','LIC_NEW_Business Registration Company','LIC_NEW_Business Registration Verification','LIC_NEW_LIQ_Application','LIC_NEW_LIQ_Application_Review','LIC_NEW_LIQ_Sole_application','LIC_Other_Employee_License','LIC_Other_Employee_License_Widgets','LIC_Remarks','Liquor Applications','Liquor Applications CEO','Liquor Applications MANCO','Liquor Applications MANCO Widgets','Liquor Licence Application','Liquor Licence Application Sole','Liquor Licence Application Sole Widgets','Liquor Licence Application Widgets','Liquor_Applications_CEO_Approve','Liquor_Applications_CEO_Attachments','Liquor_Applications_CEO_Comments','Liquor_Applications_CEO_Reject','Liquor_Applications_CEO_Sent_to_Board','Liquor_Applications_MANCO_Approve','Liquor_Applications_MANCO_Attach','Liquor_Applications_MANCO_Attachments','Liquor_Applications_MANCO_Comments','Liquor_Applications_MANCO_Manco_Comments','Liquor_Applications_MANCO_Manco_Comments_Readonly','Liquor_Applications_MANCO_Sent_to_CEO','Liquor_Licence_Application_Attach','Liquor_Licence_Application_Attachments','Liquor_Licence_Application_Comments','Liquor_Licence_Application_Declarations','Liquor_Licence_Application_Investigations','Liquor_Licence_Application_Objections','Liquor_Licence_Application_Payment','Liquor_Licence_Application_Print','Liquor_Licence_Application_Sole_Attach','Liquor_Licence_Application_Sole_Attachments','Liquor_Licence_Application_Sole_Comments','Liquor_Licence_Application_Sole_Declarations','Liquor_Licence_Application_Sole_Investigations','Liquor_Licence_Application_Sole_Objections','Liquor_Licence_Application_Sole_Print','Liquor_Licence_Application_Sole_Submit','Liquor_Licence_Application_Submit','localadmn','Lock Date','Mapping_Terminate_Approval','Mapping_Terminate_Approval_Widgets','Mapping_Terminate_Requests','Mapping_Terminate_Widgets','MER Business Registration Sole Proprietor','MER Charts','MER User1 Widgets','MER User2 Widgets','Mini PhpAdmin','Mpumalanga Admin','Mpumalanga Setup','Multi IP','National Employee Licence','National_Employee_Licence_Attach','National_Employee_Licence_Attachments','National_Employee_Licence_Submit','Objection Widgets','Objections for Client','Objections Report','Objection_Attach','Objection_Attachments','Objection_Close','Objection_Respond','Objection_submit','Objection_View_Chat','obj_raise_new_obj','Obj_View','Open Business Registration','Open Business Registration Sole','Open Consultant Mapping','Open Customer Mapping','Open Liquor Licence Application','Open Liquor Licence Application Sole','Open objection','Operations Report','Operations Report Inspector','Operations Report Inspector Widgets','Operations Report Widgets','Other Employee Licence','Other Licence Certificates','Other_Employee_Licence_Attach','Other_Employee_Licence_Attachments','Other_Employee_Licence_Submit','Project Manager','quaterly_audit_reports_manager','Raise Additional Invoice','Remittance Manager','Remittances Upload','Remittances_Upload_Attach','Remittances_Upload_Compare_Files','Remittances_Upload_Delete','Remittances_Upload_Flash_Lines','Remittances_Upload_Flash_Upload','Remittances_Upload_Process','Remittances_Upload_Remittances_Upload','Remittances_Upload_Remittance_Lines','Removal Applications','Removal Applications Widgets','Renewal Applications','Respond Objection','Revoke Applications for Approval','Revoke Applications for Approval Widgets','Revoke_Self_Exclusion','Revoke_Self_Exclusion_Approval','Revoke_Self_Exclusion_Approval_Widgets','Revoke_Self_Exclusion_Reject','Revoke_Self_Exclusion_Request','Revoke_Self_Exclusion_Shortfall','Revoke_Self_Exclusion_Submit','Revoke_Self_Exclusion_Widgets','Risk Masters','Risk Update','Round Robin CEO','Round Robin CEO Widgets','Round Robin Initiation','Round Robin MANCO','Round Robin Submission','RR_Dashboard','SA ID Validation','Scheduled Investigations Applicant','Scheduled Investigations Invoice widgets','Scheduled_Investigations_Applicant_Attach','Scheduled_Investigations_Applicant_Attachments','Scheduled_Investigations_Applicant_Pay_Online','Scheduled_Investigations_Applicant_Submit_Payment_Proof','Self_Exclusion_Approval_Widgets','Self_Exclusion_Approve','Self_Exclusion_Reject','Self_Exclusion_Request','Self_Exclusion_Submit','Self_Exculsion_Widgets','setupadmin','Submitted Revoke Applications','Submitted Revoke Applications Widgets','sAdmin','Suspension Actions','Suspension and Revoke Applications','Suspension Application Widgets','Tickets Admin','Tickets Consultants','TKT_Tickets','Transfer Applications','Transfer Applications Widgets','User','User Doc Upload','View License Applications','View My Clients','Voluntary Cancellation Widgets','Voluntary Cancellations') and licence in ('3 level deployment','Academics','Admin Panel','Attachment Versioning','Basic','Batch Manufacturing','Configuration','Context licence','CRM','CRM - Campaign','Custom Built','Custom Forms','Customization','Data warehouse','Development','Education','Email','Employee','Enterprise','Equipment','ERP Mobile Access','Favorites','Finance','Finance-auto-jv','Finance-BRS','Finance-BRS-Excel','Finance-Budgets','Finance-Customer Reciepts','Finance-MIS Group','Finance-PDC','Finance-provision-jv','Finance-Vendor Payments','Financial Year','Fingerprint','Fixed Assets','For Demo only','Geo Location','Global Search','GRN-Rejection','Hide Full screen button','Hide landing page profile DIV','Hide top Fin year','HR','HR Attendence','HR Child data','HR Expenditure','HR Primary','HR Recruitment','HR Talent','HR-Appraisals','HR-ESS','HR-Leaves','HR-Training','Inventory control','Local Expenditure','Lock production forms','Maker Checker','Maker Checker Signature','New Registration','Notification Alerts','Office','Office KM tree','Office meetings','Office notices','Office Tasks','Offline','Pay Roll','Payroll - Leaves','Plant Maintenance','Plumbee','Plumbee Chat','POC','Portal','Production','Production-BOM','Production-log','Production-process','Professional','Project-BOQ','Projects','Projects-WBS','Purchase','Purchase-capitalisation','Purchase-Enquiry','Purchase-Inventory Control','Purchase-job order','Purchase-warranty','QA ERP Project','QC','QC-Instruments','QC-Material Spects','QC-Product Spects','Reports-book','Role Delegation','Role Shifting','RSS Feed','Sales','Sales Credit Limit','Sales targets','Sales-Inventory Control','Sales-Stock transfer','Sales-Trip sheet','Sales-warranty','Server status','Setup-Checklists','Setup-Questions and Answers','Setup-Sflow','Setup-Triggers','Signature','Simplelaw','SMS','Sticky Notes','Stocks','Tasks','Telegram','Temporary','Time sheets','Top shortcut search','Trading','Warehouse','Web Service','Webcam','Workflow','Write Log','Dashboard date range')   and ( pgid='quaterly_audit_reports_manager' or  pgid='quaterly_audit_reports_manager') and ( pgid='quaterly_audit_reports_manager' or  tags not like '%Hide For MER%')  order by slno


		selrec * from _pb_bank_receipts where linkedid='1000002731_ybeuwf'  and recordtype='Remittance Penalty Fee'

		selrec * from _pb_bank_receipts where linkedid='1000002731_ybeuwf'  and recordtype IN ('Remittance Penalty Fee')

		selrec * from _pb_bank_receipts where linkedid='1000002731_ybeuwf'  and recordtype IN ('Remittance Penalty Fee')
 
 1.store the wagering system in the headrecord will inserting the declarations.

 op_licenceno varchar 20

 site aplicattion licence will be crated by only the route user
 sp-on-off

 renewal for the route operater it has to show the site licences to renuval

 will creating the site licence by the route than we have to link the route licence


 selrec code,name,quarter,consumption_code,financialyear,investigationstatus,recordstatus from _pb_mer_folders where recordtype='Folder 1'

13-07-2026
add the picker of auditor in the audit execution and add the all in the customer picker in all reports

resize the pickers and check the data of Financial Year End Date is getting or not
 
add the role as audit repots to all the reports



review points reports:

levy report and quaterly report:

Financial Year, mounth,industry,cust,licence no order of fillters

levy and quatarly two diff reports

AFS:

by cliking the proceed it resing the all filters

Financial Year End Date change the date formate - 31-January it will come as this formate

afs Submition date in the AFS extension

Financial Year End Date adding the 120 days as original date and after that extension date.

Audit extension:

fy ,quater,indutry,cust, status,

Audit status change the name execusion status

inpector status as audit status

final action filter and field.

Customer reference number
Business name	
Industry
Financial year
Quarter	
Execusion status
Audit status
Auditor	Assigned at	Report
submitted date

creat a report like the finance invice for the audit and remov ethe Licence Number ,Application Number,Trading Name


audit fee, audit fine, afs

AFS Extension

Application Number
Customer Reference Number
Full Name of the Contact Person
Registered Name
Business Registration Number
Financial Year End Date
Due date(Financial Year End Date + 120 days)
Extension Date
Extension Submitted Date
Status

AFS

Application Number
Customer Reference Number
Full Name of the Contact Person
Registered Name
Business Registration Number
Financial Year End Date
AFS Submitted Date
Status



14/07/2026

levy 
1.add validation to the excel upload to check the dublicates of the type and mode of same licence number.

2.remove the -99-00 from the ggr field using the javascript

3.eft referance has to show after the compare file verify - done

4.re-check and change the msgs of error msg of compare file 

5.for the sole propirator it has to show bussinesss name in the finance payments.


Quaterly review system

1.add the month,ggr,levy,submitted date, under payment, late payment. 

2.back button or show in the edit for the under payment inv.

3.if the user click the forward to am it show the hint for the under payments like 
mounth :may
underpayment amount
of each reocrd.

4.if the click the raise button it has to only to refresh the child.


360 dgree report
1.show the under payment of the quaterly and also caluculate the totals of those.
2.it is shwing the dubble amount in the levy calculation it is calculating the levy and Quaterly.


Levy

1.Add validation to the Excel upload to check for duplicate Type and Mode entries for the same licence number.
2.Remove the 2-999-88 value from the GGR field using JavaScript. (Done)
3.Display the EFT Reference only after the Compare File has been verified. (Done)
4.Review and update the error messages displayed during Compare File validation.
5.For Sole Proprietors, display the Business Name in the Finance Payments section. - (need to discuss with vamshi)

Quarterly Review System

1.Add the following fields:
	Month,GGR,Levy,Submitted Date,under Payment amounts, Late Payment amounts
2.Add a Back button or provide an Edit option for Underpayment Invoices. - (work with mirza)
3.When the user clicks Forward to AM, display a summary of the underpayments, including:
	Month (e.g., May)
	Underpayment amount for each record in hint.
	When the user clicks the Raise button, only the child section should be re-load.

360 Degree Report

1.Display the quarterly underpayments and calculate the total underpayment amount.
2.The levy amount is being calculated twice. It is currently including both the Levy and Quarterly values, resulting in a duplicate total. This needs to be corrected.

1.check the levy amount showd not be duble and add the type differance
2.add the proceed button.
3.show sequence wise fY drop down.
4.add the year also in the graph headings.


17-07-2026
levy report:

1.remov the wagering system - done
2.remname levies amount as levy amonunt . -done
3.picker name licence number as cust ref. - done
4.cust ref ,licence number . -done
5.cust ref seleted than selected licences should show. change the filter first cust next licence. -done


execution report:

1.remove the audit status.
3.action status to final action status.

Quaterly report:

4.show 3 filter in the QR
change the caption Industry Type to Industry
cust ref,cust buss,licence ,,, Quarter,Month/Year ,

 Declaration
 GGR  levy

chang the name Actual GGR Paid to latest System Report GGR

System Report  latest System Report
ggr levy       ggr levy

Status

AFS and AFS extention:

add the finacial year feild
add the due date feild (Financial Year End Date +120 days)

remove the Full Name of the Contact Person

Financial Year End Date,due date,AFS Submitted Date

change Extension Submitted Date to Extension requested on



audit finance report

add the credited paid



Casino ,Q1_2026-27 ,May-2026

txt3 - auditor-old , ggr
unclaimed - auditor-old , unclaimed
txt2 - auditor-old , total-levy

systemggr - auditor-new , ggr
unclaimedggr - auditor-new , unclaimed
txt4 - auditor-new , total-levy

<!-- unclaimedggr - declaration unclaimed
unclaimedlevy - declaration unclaimed levy -->







SOLO -> licence on/off 
company manager -> route licence ->create site records


selrec * from _pb_email_queue order by createdat limit 10



selrec Licence_No,Trading_Name,custrefno,Business_Reg, Consumption_Code,Description, Status,LPM_Site_A,op_licenceno from _pb_certificates where Industry='Gambling' and Consumption_Code like 'Site%' and status='Active' and op_licenceno='9-2-1-20349' and LPM_Site_A IS NOT NULL and TRIM(LPM_Site_A) <> ''