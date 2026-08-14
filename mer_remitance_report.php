<?php
if($dovar!="plumbee") exit("Invalid Direct call");  // Primary direct call threat	
if($_POST["xsubmit"]!="Excel" and $_POST["xsubmit"]!="CSV" and $_POST["xsubmit"]!="PDF Download")
	fw_output("<script> frameSize('List');</script>", "script");
$limit = 10; // Number of records per page
$reportName = "Remittances Report";
$encLogoName = getValueForPS("selrec encfilename from _pb_attachments where linkedid in (select id from _pb_setup where companycode='".$_SESSION["companycode"]."') and subject='New Logo'");
$img = "<img alt='Logo' border=0 src='".APPFULLPATH."do.php?".pw_enc("pw=Fw_imageview.php&rq1=".$encLogoName."&domain=pb")."' style='width:80px'>";
$formStyleStr = "
<style>
.merBackground {
    opacity: unset !important;
    background-color: #85550040;
    vertical-align: middle !important;
}
.merFont1 {
    color: #052866;
    font-family: Poppins, sans-serif;
    font-size: 20px;
    text-align: center !important;
    padding-top: 5px !important;
    padding-bottom: 5px !important;
    padding-right: 200px !important;
}
.merFont2 {
    color: #052866;
    font-family: Poppins, sans-serif;
    font-size: 20px;
    text-align: center !important;
    padding-top: 5px !important;
    padding-bottom: 5px !important;
}
.textAlignMiddle {
    vertical-align: middle !important;
    padding: 5px !important;
    box-sizing: border-box;
}
.divScroll {
    overflow-x: auto;
    height: 73.2%;	
    max-width: 100%;
}
.divScroll1 {
    overflow-x: auto;
}
#borderTable {
    table-layout: fixed;
    width: 100%;
}
#borderTable th, #borderTable td {
    border: solid 1px white;
    width: 16.66%; /* Equal width for 6 columns */
    box-sizing: border-box;
    padding: 5px;
}
#borderTable tr:hover {
    background: #d3e0f2;
}
.container-fluid1 {
    margin-right: 5px !important;
    margin-left: 5px !important;
}
.mb-0i {
    margin-bottom: 0px !important;
}
.mt-5pi {
    margin-top: 5px !important;
}
.mb-5pi {
    margin-bottom: 5px !important;
}
.dispNone {
    display: none;
}
.pb-5 {
    padding-bottom: 5px;
}
.pagenationForm {
    margin-top: 3px;
    margin-right: 3px;
    float: right;
}
.headTrWrap {
    word-wrap: break-word;
    overflow: hidden;
    text-overflow: ellipsis;
}
.trWidth-150 {
    width: 150px !important;
}
.trWidth-80 {
    width: 80px !important;
}
.amendedRow {
    background-color: #f8f9fa;
    font-style: italic;
    border-top: 2px solid #ccc;
}
.amendedTable {
    width: 100%;
    table-layout: fixed;
}
.amendedTable th, .amendedTable td {
    border: 1px solid #ddd;
    padding: 5px;
    box-sizing: border-box;
    width: 20%; /* Equal width for 5 columns */
}
.amendedTable th {
    background-color: #e9ecef;
    font-weight: bold;
    text-align: left;
}
.oldHours {
    background-color: #e8ecef; 
}
.newHours {
    background-color: #d6dde4; 
}
.oldTerms {
    background-color: #e8ecef; 
}
.newTerms {
    background-color: #d6dde4; 
}
</style>

<style type='text/css' media='print'>
    @page {
        size: auto;
    }
    @media print {
        @page {
            margin-bottom: 10;
            margin-top: 30;
        }
        #borderTable th, #borderTable td {
            width: 16.66%;
        }
        .amendedTable th, .amendedTable td {
            width: 20%;
        }
    }
</style>

<script>
function printDiv(divID) {
    var originalContents = document.getElementById('MainPH').innerHTML;
    document.getElementById('captionPrint').style.display = 'block';
    document.getElementById('MainPH').innerHTML = '';
    window.print();
    document.getElementById('captionPrint').style.display = 'none';
    document.getElementById('MainPH').innerHTML = originalContents;
}
</script>
";

if ($_REQDATA['rq1'] == "amend") {

    fw_output(popupBand("Pick Licence Number")); 
    fw_output("<script>setPopup('MEDIUM');</script>", "script");

    fw_output("<script>
        function PickLicence(licNo, encLicNo){
        	// console.log(licNo);
            parent.frames['listf'].document.getElementById('txt_licence').value = licNo;
             console.log('hi2');
            parent.frames['listf'].document.getElementById('enc_licence').value = encLicNo;
            parent.document.getElementById('popfdiv').style.display='none';
           
        }
        function typSearchLic(o){
            if(o.value.length >= 3 && o.value != oldval) Licence.searchsubmit.click();
            oldval = o.value;
        }
    </script>", "script");

    // Popup HTML
    $str = "<body><div class='bs-popup-body bs-spacer3'>
            <table class='table table-striped table-condensed' width='100%'>"
            . formTagOpen("Licence") .
            "<tr>
                <td>Search &nbsp;&nbsp;&nbsp; " 
                . fw_input("search", "type='text' onkeyup='typSearchLic(this);' autofocus size=20 class='txt'", $_POSTDATA['search']) . 
                "</td>
                <td>" . fw_input("searchsubmit", "type='submit' class='btn btn-info btn-xs'", "Proceed") . "</td>
            </tr>"
            . formTagClose() .
            "<tr><th>Licence Number</th><th>Trading Name</th></tr>";

    $sqlLic = "selrec Licence_No, Trading_Name 
               from _pb_certificates 
               where status in ('Active','Amended')
                 and (Licence_No like '%" . $_POSTDATA['search'] . "%'
                   OR Trading_Name like '%" . $_POSTDATA['search'] . "%')
               group by Licence_No
               order by Licence_No";

    $resLic = PW_sql2rsPS($sqlLic);

    while ($dsLic = PW_fetchArray($resLic)) {
        $encLic = pw_enc($dsLic['Licence_No']);
        $str .= "<tr>
                    <td class='bs-popup-link' 
                        onclick='PickLicence(\"".$dsLic['Licence_No']."\",\"".$encLic."\");'>
                        ".$dsLic['Licence_No']."
                    </td>
                    <td>".$dsLic['Trading_Name']."</td>
                 </tr>";
    }

    fw_output($str . "</table></div></body>");
    exit;
}

if($_POST["xsubmit"]!="Excel" and $_POST["xsubmit"]!="CSV" and $_POST["xsubmit"]!="PDF Download")	fw_output($formStyleStr,"script");

$reportStr = "";
$formHeader = getHeader($reportName, $img);	
$reportStr .= $formHeader;
if($_POST["xsubmit"]!="Excel" and $_POST["xsubmit"]!="CSV" and $_POST["xsubmit"]!="PDF Download")	fw_output($reportStr);
if($_POST["xsubmit"]!="Excel" and $_POST["xsubmit"]!="CSV" and $_POST["xsubmit"]!="PDF Download")	{
	fw_output("<div class='container text-center mt-5pi' id='LoaderGif'><div class='text-center'><img src='LoaderIcon.gif' width='50px' height='50px'></div></div>");
	ob_flush();
	flush();
}

	if ($_POST["Submit"] == "Proceed" || isset($_POST["xsubmit"])) 
	{
    // ===== GET FILTERS =====
	$filterLicenceRaw = isset($_POST["filterLicence"]) ? $_POST["filterLicence"] : "";
	$filterLicParts = explode("::", $filterLicenceRaw);  
	$filterLicence = trim($filterLicParts[0]);  // TAKE ONLY first part (actual licence no)
	
	$filter2 = isset($_POST["filter2"]) ? trim($_POST["filter2"]) : "";

    // ===== WHERE CLAUSE =====
    $whrArr = [];
    // $whrArr[] = "l.recordtype IN ('Amendment Licence Application','Amendment Licence Application Individual')";
    // $whrArr[] = "l.recordstatus != 'Head-Submitted'";
    // $whrArr[] = "DATEDIFF(c.expiry,CURDATE() )<='120' and c.expiry>=CURDATE()";

	// printr($filterLicence);exit;
	
	$filterLicence = $_POST['txt_licence'];
	if ($filterLicence != "" && strtolower($filterLicence) != "all") {
	    $whrArr[] = "licensenumber = '" . addslashes($filterLicence) . "'";
	}

    // if ($filter2 !== "" && strtolower($filter2) !== "all") {
    //     $filter2_parts = explode("::", $filter2);
    //     $clean_filter2 = $filter2_parts[0];
    //     if ($clean_filter2 !== "" && strtolower($clean_filter2) !== "all") {
    //         $whrArr[] = "c.industry = 'Gambling'";
    //     }
    // }
    
    $filterIndustry = $_POST["filterIndustry"] ?? "All";
	if (strpos($filterIndustry, "::") !== false) {
	    $filterIndustry = explode("::", $filterIndustry)[0];
	}
	
	if ($filterIndustry != "" && strtolower($filterIndustry) != "all") {
	    $whrArr[] = "industry = '".addslashes($filterIndustry)."'";
	}
	  // ===== DATE RANGE FILTER =====
	$date_from = $_POST["date_from"] ?? "";
	$date_to = $_POST["date_to"] ?? "";
	
	if ($date_from != "") {
	    $sqlDateFrom = date("Y-m-d", strtotime($date_from));
	    $whrArr[] = "DATE(recorddate) >= '$sqlDateFrom'";
	}
	
	if ($date_to != "") {
	    $sqlDateTo = date("Y-m-d", strtotime($date_to));
	    $whrArr[] = "DATE(recorddate) <= '$sqlDateTo'";
	}



	$whereClause = "1=1";
	if (!empty($whrArr)) {
	    $whereClause .= " AND " . implode(" AND ", $whrArr);
	}
	$isExport = (isset($_POST["xsubmit"]) && ($_POST["xsubmit"] == "Excel" || $_POST["xsubmit"] == "CSV" || $_POST["xsubmit"] == "PDF Download"));
	
	$reportHeadCaptions = [
	    "Licence Number", "Cust Ref Number","Trading Name","Industry", "Month/Year","Wagering System","Gross Gambling","Levies Amount","System Report GGR", "System Report Levies Payable","Under Payment","Under Payment Paid","Late Payment","Late Payment Paid"];
	
	$reportDataColumns = [
	    "licensenumber","custrefno" ,"tradingname","industry", "monthyear","wageringsystem","Total_grossgambling_cems","levies_amount","systemggr","systemlevy","under_fee","under_paid","late_fee","late_paid"
	];

	$totalFields = [
	    'Total_grossgambling_cems',
	    'levies_amount',
	    'systemggr',
	    'systemlevy',
	    'under_fee',
	    'under_paid',
	    'late_fee',
	    'late_paid'
	];




    // ===== PAGINATION =====
    $limit = 10;
    $offset = 0;
    $page = 1;
    $totalRecK = 0;

    if (in_array($_POST["Submit"], ["Proceed", "Movefirst", "Previous", "Movenext", "Movelast", "page"])) {
       $countSQL = "selrec count(*) from _pb_remittancehead where $whereClause";

        $totalRecK = getValueForPS($countSQL);

        $getPageArr = getPagenationArr($totalRecK, $_POST, $limit);
        $page = $getPageArr["page"];
        $offset = $getPageArr["offset"];
    }
	// $isExport = ($_POST["xsubmit"] == "Excel" || $_POST["xsubmit"] == "CSV" || $_POST["xsubmit"] == "PDF Download");

  
 //$sql="SELREC licensenumber,industry,monthyear,total_taxtopay,total_taxableamount,total_excessliability,total_payout,total_winningstake,total_originalstake,paymentmode,levies_amount,custrefno,tradingname,licensetype,txt1,txt2,wageringsystem from _pb_remittancehead  GROUP by licensenumber,wageringsystem";
 
	$sql = "
	    SELREC 
	        licensenumber,
	        industry,
	        id,
	        monthyear,
	        total_taxtopay,
	        total_taxableamount,
	        total_excessliability,
	        total_payout,
	        total_winningstake,
	        total_originalstake,
	        paymentmode,
	        levies_amount,
	        systemggr,
	        systemlevy,
	        custrefno,
	        tradingname,
	        licensetype,
	        txt1,
	        txt2,
	        wageringsystem
	    FROM _pb_remittancehead
	    WHERE $whereClause
	";




	// printr($sql);
    // Add pagination if needed
   if (!$isExport && in_array($_POST["Submit"], ["Proceed", "Movefirst", "Previous", "Movenext", "Movelast", "page"])) {
    $sql .= " LIMIT $offset, $limit";
	}
	


	// ===== FETCH DATA =====
	if ($isExport) {
	    $exportSQL = preg_replace("/limit\s+[0-9]+\s*,\s*[0-9]+/i", "", $sql);
	    $exportSQL = trim($exportSQL);
	
	    $res = PW_sql2rsPS($exportSQL);
	
	} else {
	    $res = PW_sql2rsPS($sql);
	}

    // ===== EXPORT: CSV =====
	if ($_POST["xsubmit"] == "CSV") {
	    $csvStr = getHeadTR($reportHeadCaptions, "", "", "CSV");
		$totals = [];
		foreach ($totalFields as $f) {
		    $totals[$f] = 0;
		}
	    while ($ds = PW_fetchAssoc($res)) {
	
	        $ds["Total_grossgambling_cems"] = getGrossGamblingCems($ds["id"]);
	
	        $inv = getInvestigationFeeDetails($ds['id']);
	        $ds['under_fee']     = $inv['under_fee'];
	        $ds['under_paid']   = $inv['under_paid'];
	        $ds['late_fee']     = $inv['late_fee'];
	        $ds['late_paid']    = $inv['late_paid'];
			// ===== FORCE ZERO FOR BLANKS =====
			foreach ($totalFields as $f) {
			    $ds[$f] = (is_numeric($ds[$f]) ? $ds[$f] : 0);
			    $totals[$f] += $ds[$f];
			}
	        $csvStr .= displayTD($ds, "", "CSV", $reportDataColumns);
	    }
			$csvStr .= "TOTAL,,,,,,"
		    . $totals['Total_grossgambling_cems'] . ","
		    . $totals['levies_amount'] . ","
		    . $totals['systemggr'] . ","
		    . $totals['systemlevy'] . ","
		    . $totals['under_fee'] . ","
		    . $totals['under_paid'] . ","
		    . $totals['late_fee'] . ","
		    . $totals['late_paid'] . "\n";

	    getcsv($csvStr, "Remittances_Report.csv");
	    exit;
	}
	
	
	    // ===== EXPORT: EXCEL =====
if ($_POST["xsubmit"] == "Excel") {

    $from = $_POST['date_from'] ?? '-';
    $to   = $_POST['date_to'] ?? '-';

    $colspan = count($reportHeadCaptions);

    $RepBodyStr = "
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
            font-family: Calibri, Arial;
            font-size: 12px;
        }
        th {
            background-color: #052866;
            color: #ffffff;
            font-weight: bold;
            text-align: center;
            border: 1px solid #000;
            padding: 6px;
        }
        td {
            border: 1px solid #000;
            padding: 6px;
            text-align: center;
        }
        .title {
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            padding: 10px;
        }
        .filters {
            font-size: 13px;
            text-align: center;
            font-weight: bold;
            background: #f2f2f2;
            padding: 6px;
        }
        .total {
            font-weight: bold;
            background: #e9ecef;
        }
    </style>

    <table>
        <!-- REPORT TITLE -->
        <tr>
            <td colspan='{$colspan}' class='title'>REMITTANCES REPORT</td>
        </tr>

        <!-- DATE FILTERS -->
        <tr>
            <td colspan='{$colspan}' class='filters'>
                From Date : {$from} &nbsp;&nbsp;&nbsp; To Date : {$to}
            </td>
        </tr>

        <tr><td colspan='{$colspan}'></td></tr>

        <!-- TABLE HEADER -->
        <tr>";

    foreach ($reportHeadCaptions as $head) {
        $RepBodyStr .= "<th>{$head}</th>";
    }

    $RepBodyStr .= "</tr>";

    $totals = [];
    foreach ($totalFields as $f) {
        $totals[$f] = 0;
    }

    while ($ds = PW_fetchAssoc($res)) {

        $ds["Total_grossgambling_cems"] = getGrossGamblingCems($ds["id"]);

        $inv = getInvestigationFeeDetails($ds['id']);
        $ds['under_fee']   = $inv['under_fee'] ?: 0;
        $ds['under_paid'] = $inv['under_paid'] ?: 0;
        $ds['late_fee']   = $inv['late_fee'] ?: 0;
        $ds['late_paid']  = $inv['late_paid'] ?: 0;

        foreach ($totalFields as $f) {
            $ds[$f] = is_numeric($ds[$f]) ? $ds[$f] : 0;
            $totals[$f] += $ds[$f];
        }

        $RepBodyStr .= "<tr>";
        foreach ($reportDataColumns as $col) {
            $RepBodyStr .= "<td>" . htmlspecialchars($ds[$col] ?? '-') . "</td>";
        }
        $RepBodyStr .= "</tr>";
    }

    // TOTAL ROW
    $RepBodyStr .= "
        <tr class='total'>
            <td colspan='6' style='text-align:right;'>TOTAL</td>
            <td>{$totals['Total_grossgambling_cems']}</td>
            <td>{$totals['levies_amount']}</td>
            <td>{$totals['systemggr']}</td>
            <td>{$totals['systemlevy']}</td>
            <td>{$totals['under_fee']}</td>
            <td>{$totals['under_paid']}</td>
            <td>{$totals['late_fee']}</td>
            <td>{$totals['late_paid']}</td>
        </tr>
    </table>";

    getExcel($RepBodyStr, "Remittances_Report");
    exit;
}
	
	    // ===== EXPORT: PDF =====
if ($_POST["xsubmit"] == "PDF Download") {

    while (ob_get_level()) ob_end_clean();
    require_once(THIRDPARTY . "TCPDF/tcpdf.php");

    $from = $_POST['date_from'] ?? '-';
    $to   = $_POST['date_to'] ?? '-';

    /* ========= COMPANY LOGO ========= */
    $encLogoName = getValueForPS("selrec encfilename from _pb_attachments 
        where linkedid in (select id from _pb_setup where companycode='".$_SESSION["companycode"]."') 
        and subject='New Logo'");

    /* ========= FOOTER CLASS ========= */
    class MYPDF extends TCPDF {
        public function Footer() {
            $this->SetY(-10);
            $this->SetFont('helvetica','',8.5);
            $dateTime = "Generated On : ".date("d-m-Y H:i:s");
            $pageNo   = "Page ".$this->getAliasNumPage()."/".$this->getAliasNbPages();
            $this->Cell(0,5,$pageNo."  |  ".$dateTime,0,0,'R');
        }
    }

    /* ========= PDF INIT ========= */
    $pdf = new MYPDF('L','mm','A4',true,'UTF-8',false);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(true);
    $pdf->SetMargins(10,18,10);
    $pdf->SetAutoPageBreak(true,12);
    $pdf->AddPage();

    /* ========= LOGO ========= */
    if ($encLogoName) {
        $logoPath = APPFULLPATH."do.php?".pw_enc("pw=Fw_imageview.php&rq1=".$encLogoName."&domain=pb");
        $pdf->Image($logoPath, 10, 8, 16);
    }

    /* ========= TITLE ========= */
    $pdf->SetY(10);
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->Cell(0, 8, 'REMITTANCES REPORT', 0, 1, 'C');

    /* ========= DATE LINE ========= */
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(0, 6, "From Date : $from    To Date : $to", 0, 1, 'C');

    $pdf->Ln(2);
    $pdf->Line(10, $pdf->GetY(), 287, $pdf->GetY());
    $pdf->Ln(4);

    /* ========= TABLE HEADER STYLE ========= */
    $pdf->SetFont('helvetica', 'B', 7);
    $pdf->SetFillColor(5, 40, 102);
    $pdf->SetTextColor(255);

    $w = [20,24,42,18,18,22,20,18,18,20,16,18,16,18];

    foreach ($reportHeadCaptions as $i => $head) {
        $pdf->MultiCell($w[$i], 9, $head, 1, 'C', true, 0);
    }
    $pdf->Ln();

    $pdf->SetFont('helvetica', '', 8);
    $pdf->SetTextColor(0);

    /* ========= TOTAL INIT ========= */
    $totals = [];
    foreach ($totalFields as $f) $totals[$f] = 0;

    $res = PW_sql2rsPS($exportSQL);

    while ($ds = PW_fetchAssoc($res)) {

        $ds['Total_grossgambling_cems'] = getGrossGamblingCems($ds['id']);
        $inv = getInvestigationFeeDetails($ds['id']);

        $ds['under_fee']  = $inv['under_fee'] ?: 0;
        $ds['under_paid'] = $inv['under_paid'] ?: 0;
        $ds['late_fee']   = $inv['late_fee'] ?: 0;
        $ds['late_paid']  = $inv['late_paid'] ?: 0;

        foreach ($totalFields as $f) {
            $ds[$f] = is_numeric($ds[$f]) ? $ds[$f] : 0;
            $totals[$f] += $ds[$f];
        }

        $row = [
            $ds['licensenumber'],
            $ds['custrefno'],
            $ds['tradingname'],
            $ds['industry'],
            $ds['monthyear'],
            $ds['wageringsystem'],
            number_format($ds['Total_grossgambling_cems'], 2),
            number_format($ds['levies_amount'], 2),
            number_format($ds['systemggr'], 2),
            number_format($ds['systemlevy'], 2),
            number_format($ds['under_fee'], 2),
            number_format($ds['under_paid'], 2),
            number_format($ds['late_fee'], 2),
            number_format($ds['late_paid'], 2),
        ];

        pdfRow($pdf, $w, $row);
    }

    /* ========= TOTAL ROW ========= */
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->SetFillColor(230,230,230);

    $pdf->Cell(array_sum(array_slice($w, 0, 6)), 7, 'TOTAL', 1, 0, 'R', true);

    foreach ($totalFields as $f) {
        $pdf->Cell(18, 7, number_format($totals[$f], 2), 1, 0, 'R', true);
    }

    $pdf->Output('Remittances_Report_' . date('Ymd_His') . '.pdf', 'D');
    exit;
}

    // ===== SCREEN DISPLAY =====
    if (in_array($_POST["Submit"], ["Proceed", "Movefirst", "Previous", "Movenext", "Movelast", "page"])) {
        // HEADER
        $RepBodyHeadStr = "<div class='container-fluid1'>
            <div class='divScroll' id='printrDiv' style='margin-top:5px;'>
            <div class='merFont2 dispNone text-center' id='captionPrint'><b><u>Amendment Report</u></b></div>";
            
        // TABLE HEADER
        $RepBodyStr = "<table id='borderTable' class='table-bordered table mb-0 textAlignMiddle' style='table-layout: fixed;'>
            <tr class='text-center active' style='color:black; position:sticky; top:-1;'>";
        foreach ($reportHeadCaptions as $head) {
            $RepBodyStr .= "<th>$head</th>";
        }
        $RepBodyStr .= "</tr>";

        // TABLE BODY
        
        
	if (pw_num_rows($res) > 0) {
		$totals = [];
		foreach ($totalFields as $f) {
		    $totals[$f] = 0;
		}

	    while ($ds = PW_fetchAssoc($res)) {
	
	        // Gross Gambling
	        $ds["Total_grossgambling_cems"] = getGrossGamblingCems($ds["id"]);
	
	        $inv = getInvestigationFeeDetails($ds['id']);
	
	        $ds['under_fee']     = $inv['under_fee'];
	        $ds['under_paid']   = $inv['under_paid'];
	
	        $ds['late_fee']     = $inv['late_fee'];
	        $ds['late_paid']   = $inv['late_paid'];
			
				// ===== FORCE ZERO FOR BLANKS =====
			foreach ($totalFields as $f) {
			    $ds[$f] = (is_numeric($ds[$f]) ? $ds[$f] : 0);
			    $totals[$f] += $ds[$f];
			}
	        $RepBodyStr .= displayTD($ds, "", "", $reportDataColumns);
	    }
	    $RepBodyStr .= "<tr style='font-weight:bold; background:#e9ecef;'>
		    <td colspan='6' class='text-right'>TOTAL</td>
		    <td>{$totals['Total_grossgambling_cems']}</td>
		    <td>{$totals['levies_amount']}</td>
		    <td>{$totals['systemggr']}</td>
		    <td>{$totals['systemlevy']}</td>
		    <td>{$totals['under_fee']}</td>
		    <td>{$totals['under_paid']}</td>
		    <td>{$totals['late_fee']}</td>
		    <td>{$totals['late_paid']}</td>
		</tr>";

	} else {
	    $RepBodyStr .= "<tr>
	        <td colspan='".count($reportHeadCaptions)."' class='text-center'>
	            No Records Found
	        </td>
	    </tr>";
	}
            

        $RepBodyStr .= "</table>";

        // FOOTER
        $RepBodyFootStr = "</div>
            <div>
                <table class='table-borderless table'>
                    <tr>
                        <td>Date & Time : <b>" . date("d-m-Y H:i:s") . "</b></td>
                        <td class='text-right'>" . getPagenationForm($totalRecK, $offset, $limit, $page) . "</td>
                    </tr>
                </table>
            </div>
        </div>";

        fw_output($RepBodyHeadStr . $RepBodyStr . $RepBodyFootStr);
    }
}

fw_output("<script type='text/javascript'>document.getElementById('LoaderGif').style.display='none';</script>", "script");
exit;

function getPagenationArr($totalRecK, $POSTDATA, $limit) {
    $page = isset($POSTDATA['pageno']) ? $POSTDATA['pageno'] : 1;
    $offset = ($page - 1) * $limit;
    $LastPage = ceil($totalRecK / $limit);
    
    if ($POSTDATA["Movefirst"] == "Movefirst") {
        $page = 1;
        $offset = 0;
    }
    if ($POSTDATA["Previous"] == "Previous") {
        $page = $POSTDATA['pageno'] - 1;
        $offset = ($page - 1) * $limit;
        if ($page <= 0) {
            $page = 1;
            $offset = 0;
        }
    }
    if ($POSTDATA["page"] == "page") {
        $page = (int)$POSTDATA['pageno'];
        if ($page <= 0) {
            $page = 1;
        }
        if ($page > $LastPage) {
            $page = $LastPage;
        }
        $offset = ($page - 1) * $limit;
    }
    if ($POSTDATA["Movenext"] == "Movenext") {
        $page = $POSTDATA['pageno'] + 1;
        $offset = ($page - 1) * $limit;
        if ($page > $LastPage) {
            $page = $LastPage;
            $offset = ($LastPage * $limit) - $limit;
        }
    }
    if ($POSTDATA["Movelast"] == "Movelast") {
        $page = $LastPage;
        $offset = ($LastPage * $limit) - $limit;
    }
    $arrRet = [];
    $arrRet["page"] = $page;
    $arrRet["offset"] = $offset;
    return $arrRet;
}
function pdfRow($pdf, $widths, $data) {

    // Calculate max row height
    $nb = 0;
    foreach ($data as $i => $txt) {
        $nb = max($nb, $pdf->getNumLines($txt, $widths[$i]));
    }
    $h = 5 * $nb;

    // Page break check
    if ($pdf->GetY() + $h > $pdf->getPageHeight() - 10) {
        $pdf->AddPage();
    }

    // Draw cells
    foreach ($data as $i => $txt) {
        $x = $pdf->GetX();
        $y = $pdf->GetY();

        $pdf->MultiCell($widths[$i], $h, $txt, 1, 'C', false, 0);
    }

    $pdf->Ln();
}

function getPagenationForm($totalRecK, $offset, $limit, $page) {
    $LastPage = ceil($totalRecK / $limit);
    $dataStr = "";
    $pagenation = "<div class='pagenationForm'>" . formTagOpen("f2");

    if ($page > 1) {
        $pagenation .= fw_input("Movefirst", "type='Submit' style='display:none;' class='btn btn-sm btn-success'", "Movefirst") .
            img("move-first.svg", "Move first", " style='cursor:pointer;width:11px;' onclick='document.getElementById(\"Movefirst\").click();'") . "&nbsp";
    } else {
        $pagenation .= img("move-first.svg", "Move first", " style='opacity:0.3;width:11px;cursor:not-allowed;'") . "&nbsp";
    }

    if ($page > 1) {
        $pagenation .= fw_input("Previous", "type='Submit' style='display:none;' class='btn btn-sm btn-success'", "Previous") .
            img("previous.svg", "Previous", " style='cursor:pointer;width:11px;' onclick='document.getElementById(\"Previous\").click();'") . "&nbsp";
    } else {
        $pagenation .= img("previous.svg", "Previous", " style='opacity:0.3;width:11px;cursor:not-allowed;'") . "&nbsp";
    }

    $pagenation .= 
        fw_input("page", "type='Submit' style='display:none;' class='btn btn-sm btn-success' id='page'", "page") .
        fw_input("currentpage", "type='hidden' id='currentpage'", $page) .
        fw_input("pageno", "id='pagenoInput' class='txt-small num' type='text' size='4' maxlength='8'", $page);

    fw_output("<script>
document.addEventListener('DOMContentLoaded', function () {
    const currentPageInput = document.getElementById('currentpage');
    const pageNoInput = document.getElementById('pagenoInput');
    const pageButton = document.getElementById('page');

    document.querySelectorAll('.num').forEach(function (input) {
        input.addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    });

    if (!currentPageInput || !pageNoInput || !pageButton) {
        console.error('Required pagination elements not found.');
        return;
    }

    function handlePageChangeSubmit() {
        const currentPage = parseInt(currentPageInput.value, 10);
        const newPage = parseInt(pageNoInput.value, 10);

        if (!isNaN(newPage) && newPage !== currentPage) {
            pageButton.click();
        }
    }

    pageNoInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            handlePageChangeSubmit();
        }
    });

    pageNoInput.addEventListener('blur', function () {
        handlePageChangeSubmit();
    });
});
</script>", "script");

    if ($page < $LastPage) {
        $pagenation .= "&nbsp" .
            fw_input("Movenext", "type='Submit' style='display:none;' class='btn btn-sm btn-success'", "Movenext") .
            img("next.svg", "Move Next", " style='cursor:pointer;width:11px;' onclick='document.getElementById(\"Movenext\").click();'") . "&nbsp";
    } else {
        $pagenation .= "&nbsp" .
            img("next.svg", "Move Next", " style='opacity:0.3;width:11px;cursor:not-allowed;'") . "&nbsp";
    }

    if ($page < $LastPage) {
        $pagenation .= fw_input("Movelast", "type='Submit' style='display:none;' class='btn btn-sm btn-success'", "Movelast") .
            img("move-Last.svg", "Move Last", " style='cursor:pointer;width:11px;' onclick='document.getElementById(\"Movelast\").click();'") . "&nbsp";
    } else {
        $pagenation .= img("move-Last.svg", "Move Last", " style='opacity:0.3;width:11px;cursor:not-allowed;'") . "&nbsp";
    }

	$pagenation .= fw_input("txt_licence", "type='hidden'", $_POST['txt_licence'] ?? "");
	$pagenation .= fw_input("enc_licence", "type='hidden'", $_POST['enc_licence'] ?? "");
	$pagenation .= fw_input("filterIndustry", "type='hidden'", $_POST['filterIndustry'] ?? "");
	$pagenation .= fw_input("date_from", "type='hidden'", $_POST['date_from'] ?? "");
	$pagenation .= fw_input("date_to", "type='hidden'", $_POST['date_to'] ?? "");
    $pagenation .= fw_input("filter1", "type='hidden'", isset($_POST['filter1']) ? $_POST['filter1'] : "");
    $pagenation .= fw_input("filter2", "type='hidden'", isset($_POST['filter2']) ? $_POST['filter2'] : "");
    $pagenation .= " " . $LastPage . " Page(s) | " . $totalRecK . " Rec(s)";
    $pagenation .= fw_input("Submit", "type='Hidden'", "Proceed");
    $dataStr .= $pagenation . formTagClose() . "</div>";
    return $dataStr;
}
function getRenewalsForLicence($licenceNo) {

    $sql = "SELREC licensenumber,industry,monthyear,total_taxtopay,total_taxableamount,total_excessliability,total_payout,total_winningstake,total_originalstake,paymentmode,levies_amount,custrefno,tradingname,licensetype,txt1,txt2,wageringsystem from _pb_remittancehead where licensenumber ='".$licenceNo."'  GROUP by licensenumber, wageringsystem    ";

    $res = PW_sql2rsPS($sql);
    $arr = [];
    while($row = PW_fetchAssoc($res)){
        $arr[] = $row;
    }
    return $arr;
}
function getGrossGamblingCems($linkedId) {
    $sql = "selrec Total_grossgambling_cems from _pb_gambling_declarartions where linkedid='".addslashes($linkedId)."'";
    return getValueForPS($sql) ?: "";
    
    $sqlinve="selrec Feetype,Days,Paid,Paymentstatus from _pb_investigations where linkedid='".addslashes($linkedId)."' and Feetype in ('Under Payment Fee','Late Payment Fee')";
    return getValueForPS($sqlinve);
}

function getInvestigationFeeDetails($linkedId) {

    $sql = "
        SELREC Feetype, Investigationfee, Paid, Paymentstatus
        FROM _pb_investigations
        WHERE linkedid = '".addslashes($linkedId)."'
          AND Feetype IN ('Under Payment Fee','Late Payment Fee')
    ";

    $res = PW_sql2rsPS($sql);

    $data = [
        'under_fee'   => '',
        'under_paid' => '',
        'under_status' => '',

        'late_fee'   => '',
        'late_paid' => '',
        'late_status' => ''
    ];

    while ($row = PW_fetchAssoc($res)) {

        if ($row['Feetype'] == 'Under Payment Fee') {
            $data['under_fee']    = $row['Investigationfee'];
            $data['under_paid']  = $row['Paid'];
            $data['under_status']= $row['Paymentstatus'];
        }

        if ($row['Feetype'] == 'Late Payment Fee') {
            $data['late_fee']     = $row['Investigationfee'];
            $data['late_paid']   = $row['Paid'];
            $data['late_status'] = $row['Paymentstatus'];
        }
    }

    return $data;
}

function displayTD($ds, $action = "", $type = "", $reportDataColumns = []) {
    if ($type == "CSV") {
        $line = [];
        foreach ($reportDataColumns as $col) {
            $val = $ds[$col] ?? "";
            $line[] = str_replace(",", " ", $val);
        }
        return implode(",", $line) . "\n";
    }
    
    $dataStr = "<tr>";
    foreach ($reportDataColumns as $col) {
        $dataStr .= "<td class='headTrWrap'>" . htmlspecialchars($ds[$col] ?? "") . "</td>";
    }
    $dataStr .= "</tr>";
    return $dataStr;
}

function getHeadTR($repHeadArr, $attributes = "", $action = "", $type = "") {
    $retStr = "";
    if ($type == "CSV") {
        foreach ($repHeadArr as $value) {
            $retStr .= $value . ",";
        }
        return trim($retStr, ",") . "\n";
    }
    $retStr = "<tr " . $attributes . ">";
    foreach ($repHeadArr as $value) {
        $retStr .= "<th class='header-md text-left headTrWrap'>" . $value . "</th>";
    }
    if ($action != "") $retStr .= "<th class='header-md text-left headTrWrap'>" . $action . "</th>";
    $retStr .= "</tr>";
    return $retStr;
}

function getFormFilters() {
    // License no uses filterLicence, industry uses filter2
    // $selectedIndustry = isset($_POST["filter2"]) ? trim($_POST["filter2"]) : "All";
    // if (strpos($selectedIndustry, "::") !== false) {
    //     $selectedIndustry = explode("::", $selectedIndustry)[0];
    // }

    // $comboIndustry = sql2Combo(
    //     "selrec lookname,lookname FROM _pb_lookups where looktype='Industry' and status='Active' order by lookname;All",
    //     "filter2", $selectedIndustry,
    //     "tags='isrequired' class='txt'"
    // );
    
     $selectedIndustry = isset($_POST["filterIndustry"]) ? trim($_POST["filterIndustry"]) : "All";
    if (strpos($selectedIndustry, "::") !== false) {
        $selectedIndustry = explode("::", $selectedIndustry)[0];
    }
    
     $comboIndustry = sql2Combo(
        "selrec lookname,lookname FROM _pb_lookups where looktype='Gambling Industry' and status='Active' order by lookname;All",
        "filterIndustry", $selectedIndustry,
        "tags='isrequired' class='txt'"
    );

	$selectedLicenceRaw = isset($_POST["filterLicence"]) ? $_POST["filterLicence"] : "All";
	$selectedLicenceParts = explode("::", $selectedLicenceRaw);
	$selectedLicence = trim($selectedLicenceParts[0]);
	
		// Default date values if empty
	if (!isset($_POST["date_from"]) || $_POST["date_from"] == "") {
	    $_POST["date_from"] = date("01-m-Y");
	}
	if (!isset($_POST["date_to"]) || $_POST["date_to"] == "") {
	    $_POST["date_to"] = date("d-m-Y");
	}


	if ($selectedLicence == "" || strtolower($selectedLicence) == "all") {
	    $selectedLicence = "All";
	}
	
	
	$selectedLicence = isset($_POST["txt_licence"]) ? $_POST["txt_licence"] : "";


   $licences = sql2Combo(
    "selrec DISTINCT licensenumber, licensenumber 
     from _pb_remittancehead
     order by licensenumber asc;
     All",
    "filterLicence",
    $selectedLicence
);


    if ($_POST['filter1'] == '') {
        $_POST['filter1'] = displayDate(date('Y-m-d'));
    }

    $filtersDiv = "";
    $filtersDiv .= "
    <div class='container-fluid1'>
        " . formTagOpen("f1") . "
        <div style='display: flex; justify-content: space-between; align-items: center;'>
            <div style='margin-left: 18%;'>
                <table class='table-borderless table textAlignMiddle'>
                   <tr>
					    <th class='textAlignMiddle'>From Date</th>
					    <td>
					        <input type='text' name='date_from' class='txt txd_datepicker' 
					               value='".($_POST["date_from"] ?? "")."'>
					    </td>
					
					    <th class='textAlignMiddle'>To Date</th>
					    <td>
					        <input type='text' name='date_to' class='txt txd_datepicker' 
					               value='".($_POST["date_to"] ?? "")."'>
					    </td>
					</tr>
            		<tr>
					    <th class='textAlignMiddle'>Licence Number</th>
					    <td class='textAlignMiddle'>
					        " . 
							fw_input("txt_licence", "type='text' readonly placeholder='Pick Licence Number' cap='Select Licence Number' class='txt'", $selectedLicence)
					        .
					        anc(
					            "pw=mer_remitance_report.php&rq1=amend",
					            img("enlarge.svg", "Select Licence", "width='14'"),
					            "popf"
					        )
					        .
					        fw_input("enc_licence", "type='hidden'", ($_POSTDATA['enc_licence'] ?? "")) 
					        . "
					    </td>
					    <th class='textAlignMiddle'>Industry Type</th>
					    <td class='textAlignMiddle'>
					        " . str_replace("class='txt'", "class='txt' style='width:200px;'", $comboIndustry) . "
					    </td>		
					</tr>
                </table>
            </div>
            <div style='display: flex; flex-direction: column; align-items: flex-end; gap: 5px;margin-right:20px;margin-bottom:10px;'>
         	    " . fw_input("Submit", "type='Submit' class='btn btn-sm btn-Primary' style='width: 132px;'", "Proceed") . "
                " . fw_input("xsubmit", "type='Submit' id='Excel' class='btn btn-sm btn-success dispNone'", "Excel") . "
                " . fw_input("xsubmit", "type='Submit' id='CSV' class='btn btn-sm btn-success dispNone'", "CSV") . "
                " . fw_input("xsubmit", "type='Submit' id='PDFDownload' class='btn btn-sm btn-danger dispNone'", "PDF Download") . "
                " . fw_input("Print", "type='button' onclick='printDiv(\"printrDiv\");' class='btn btn-sm btn-dark dispNone'", "Print") . "
                <div style='display: flex; gap: 10px; margin-top: 5px;margin-right:20px;'>
                    " . img("excelRep.png", "Excel", "width='28' class='pb-5' onclick='document.getElementById(\"Excel\").click();'") . "
                    " . img("csvRep.png", "CSV", "width='28' class='pb-5' onclick='document.getElementById(\"CSV\").click();'") . "
					" . img("pdfRep.png", "PDF", "width='28' class='pb-5' onclick='document.getElementById(\"PDFDownload\").click();'") . "
                </div>
            </div>
        </div>
        " . formTagClose() . "
    </div>";


  // datepicker scripts
$filtersDiv .= fw_output("
<style>
/* Hide days so only Month-Year can be selected */
.hide-calendar .ui-datepicker-calendar {
    display: none !important;
}
</style>

<script>
        $(function() {
            $('.txd_datepicker').datepicker({
                dateFormat: 'dd-mm-yy',
                changeMonth: true,
                changeYear: true,
                showButtonPanel: true,
                minDate: null
            });
        });
</script>
", "script");


    return $filtersDiv;
}

fw_output("
<link rel='stylesheet' href='../../dev/v4/core/extscripts/extcss/jquery-ui_77.css'>
<script src='../../dev/v4/core/extscripts/extjs/jquery-3.6.0.min_78.js'></script>
<script src='../../dev/v4/core/extscripts/extjs/jquery-ui.min_79.js'></script>
");



function getHeader($reportName, $img) {
    return "<div class='container-fluid1 mt-5pi' id='MainPH'>
    <div class='merBackground divScroll1'>
        <table class='table-borderless table-striped textAlignMiddle' width='100%'>
            <thead>
                <tr>
                    <td width='10%' rowspan='2' class='text-center'>" . $img . "</td>
                    <td width='90%' class='merFont1'><b><u>" . $reportName . "</u></b></td>
                </tr>
                <tr>
                    <td width='90%'>" . getFormFilters() . "</td>
                </tr>
            </thead>
        </table>
    </div>
</div> ";
}

function ifEmpty($value, $def) {
    return ($value == "" ? $def : $value);
}

function getcsv($str, $filename) {
    ob_clean();
    ob_start();    
    error_reporting(E_ALL);
    header("Content-Type: application/vnd.ms-excel");
    header("Expires: 0");
    header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
    header("Content-Disposition: attachment; filename=\"" . $filename . "\";" );
    fw_output($str);
    exit;
}
?>