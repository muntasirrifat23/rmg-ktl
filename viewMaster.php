<?php session_start();
include 'config.php'; ?>
<!DOCTYPE html>
<html>
<link rel="stylesheet" type="text/css" href="css/w3.css">
</link>
<link rel="stylesheet" type="text/css" href="css/mycss.css">
</link>


<head>
    <title> DetailsReport </title>
    <meta charset="UTF-8">
    <style>
        #idLoading {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.7);
            z-index: 999;
        }

        .loading-spinner {
            border: 8px solid #f3f3f3;
            border-top: 8px solid #3498db;
            border-radius: 50%;
            width: 60px;
            height: 60px;
            animation: spin 1s linear infinite;
            margin: 18% auto 12px auto;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .loading-text {
            text-align: center;
            font-weight: bold;
            color: #3498db;
        }

        input[type="submit"]:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
    </style>
    <script src="jquery.min.js"></script>
    <script type="text/javascript">
        // setInterval('onViewSewing()', 1000);
        $(document).ready(function() {
            onInputFilter();
            onLoadDate(function() {
                onViewSewing();
            });
            $("#tblMaster tbody").click(function(e) {
                onTotalFooter();
                var $tr = $(e.target).closest('tr'),
                    rowId = ($tr).attr("id"); // Here you can capture the row id of clicked cell.
                var Row = document.getElementById(rowId);
                var Cells = Row.getElementsByTagName("td");
                var mFLOOR = Cells[0].innerText;
                document.getElementById("mFLOOR").innerText = mFLOOR;
                document.getElementById("meFLOOR").innerText = mFLOOR;
                document.getElementById("mdFLOOR").innerText = mFLOOR;
                onDetails(mFLOOR);
                document.getElementById('idDetails').style.display = 'block';
            });


            $("#tblProduction tbody").click(function(e) {
                $("#tblPRDModal > tbody").empty();
                $("#tblPRDModalExt > tbody").empty();
                var $tr = $(e.target).closest('tr'),
                    rowId = ($tr).attr("id"); // Here you can capture the row id of clicked cell.
                var Row = document.getElementById(rowId);
                var Cells = Row.getElementsByTagName("td");
                var pLine = Cells[0].innerText;
                var pDate = document.getElementById('idate').value;
                var opid = 12;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxViewMasterNewPRD.php',
                    data: {
                        opid: opid,
                        pLine: pLine,
                        pDate: pDate
                    },
                    success: function(html) {
                        $('#trPRDModal').html(html);
                        //calculateTotals();
                    }
                });
                var opid = 13;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxViewMasterNewPRD.php',
                    data: {
                        opid: opid,
                        pLine: pLine,
                        pDate: pDate
                    },
                    success: function(html) {
                        $('#trPRDModalExt').html(html);
                    }
                });
                document.getElementById('idModalPRD').style.display = 'block';
            });

            /*  function calculateTotals() {
                var totalChecked = 0;
                var totalDefectCount = 0;
                var lineNo = '';

                $("#tblPRDModal tbody tr").each(function() {
                    var checked = parseInt($(this).find("td").eq(6).text());
                    var defect = parseInt($(this).find("td").eq(8).text().match(/\((\d+)\)/)[1]); // Extracting the count value inside parentheses
                    lineNo = $(this).find("td").eq(1).text(); // Assuming the LineNo is in the second column

                    totalChecked += isNaN(checked) ? 0 : checked;
                    totalDefectCount += isNaN(defect) ? 0 : defect;
                });

                var dhu = totalChecked > 0 ? Math.round((totalDefectCount / totalChecked) * 100) : 0;

                $("#tblPRDModal tbody").append(
                    `<tr>
            <td colspan="6">Total</td>
            <td>${totalChecked}</td>
            <td></td>
            <td>${totalDefectCount}</td>
            <td></td>
        </tr>
        <tr>
            <td colspan="1">DHU</td>
            <td colspan="7">${lineNo}</td>
            <td colspan="2">${dhu}%</td>
        </tr>`
                );
            } */



            $("#tblDHU tbody").click(function(e) {
                $("#tblDHUModal > tbody").empty();
                var $tr = $(e.target).closest('tr'),
                    rowId = ($tr).attr("id"); // Here you can capture the row id of clicked cell.
                var Row = document.getElementById(rowId);
                var Cells = Row.getElementsByTagName("td");
                var pLine = Cells[0].innerText;
                var pDate = document.getElementById('idate').value;

                var pFLOOR = document.getElementById("mdFLOOR").innerText;
                var opid = 31;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxViewMasterDHU.php',
                    data: {
                        opid: opid,
                        pFLOOR: pFLOOR,
                        pLine: pLine,
                        pDate: pDate
                    },
                    success: function(html) {
                        $('#trDHUModal').html(html);
                    }
                });
                document.getElementById('idModalDhu').style.display = 'block';
            });

            $("#tblEfficiency tbody").click(function(e) {
                alert('underconstruction');
                //block for present time not require.
                // var opid = 31
                // var $tr = $(e.target).closest('tr'),
                //     rowId = ($tr).attr("id"); // Here you can capture the row id of clicked cell.
                // var Row = document.getElementById(rowId);
                // var Cells = Row.getElementsByTagName("td");
                // var pLINENO = Cells[0].innerText;
                // var pBUYER = Cells[2].innerText;
                // var pSTYLE = Cells[3].innerText;
                // var pFLOOR = '0';

                // document.getElementById("mIdModalEffLine").innerText = 'Line:' + pLINENO + ",Buyer:" +
                //     pBUYER + ",Style:" + pSTYLE;

                // $.ajax({
                //     type: 'POST',
                //     url: 'ajaxViewMasterEfficiency.php',
                //     data: {
                //         opid: opid,
                //         pFLOOR: pFLOOR,
                //         pLINENO: pLINENO,
                //         pBUYER: pBUYER,
                //         pSTYLE: pSTYLE
                //     },
                //     success: function(html) {
                //         $('#trEffModal').html(html);
                //     }
                // });
                // document.getElementById('idModalEff').style.display = 'block';
            });

        });

        function onInputFilter() {
            $("#myInputSize").on("keyup", function() {
                var value = $(this).val().toLowerCase();
                $("#trPRDModalExt tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });
        };

        function onLoadDate(onComplete) {
            var opid = 33;
            $.ajax({
                type: 'POST',
                url: 'ajaxLineChange.php',
                data: {
                    opid: opid
                },
                success: function(rdate) {
                    var myDate = rdate;
                    var chunks = myDate.split('-');
                    var formattedDate = chunks[2] + '-' + chunks[1] + '-' + chunks[0];
                    document.getElementById("idate").value = formattedDate;
                    if (typeof onComplete === 'function') {
                        onComplete();
                    }
                },
                error: function() {
                    if (typeof onComplete === 'function') {
                        onComplete();
                    }
                }
            });
        }

        function setLoading(isLoading) {
            document.getElementById('idLoading').style.display = isLoading ? 'block' : 'none';
            var btnIds = ['btnDisplay', 'btnCombine', 'btnPadsewing', 'btnPacking'];
            for (var i = 0; i < btnIds.length; i++) {
                var b = document.getElementById(btnIds[i]);
                if (b) {
                    b.disabled = isLoading;
                }
            }
        }

        function onViewSewing() {
            var opid = 1;
            //var idate = document.getElementById("idate").value;
            setLoading(true);
            $.ajax({
                type: 'POST',
                url: 'ajaxViewMaster.php',
                data: {
                    opid: opid
                },
                success: function(html) {
                    if ($.trim(html) === '') {
                        html = '<tr><td colspan="17" class="w3-center w3-text-red">No data found</td></tr>';
                    }
                    $('#cinput').html(html);
                    onTotalFooter();
                },
                error: function() {
                    alert('Data load failed. Please check connection and try again.');
                },
                complete: function() {
                    setLoading(false);
                }
            });

        }

        function onDateSelectSewing() {
            var idate = document.getElementById('idate').value;
            if (!idate) {
                alert('Please select a date first.');
                return;
            }
            document.getElementById('idDetails').style.display = 'none';
            $('#tblMaster tbody').empty();
            $('#tblProduction tbody').empty();
            $('#tblEfficiency tbody').empty();
            $('#tblDHU tbody').empty();
            var opid = 1;
            setLoading(true);
            $.ajax({
                type: 'POST',
                url: 'ajaxViewMaster.php',
                data: {
                    opid: opid,
                    idate: idate
                },
                success: function(html) {
                    if ($.trim(html) === '') {
                        html = '<tr><td colspan="17" class="w3-center w3-text-red">No data found for selected date</td></tr>';
                    }
                    $('#cinput').html(html);
                    onTotalFooter();
                },
                error: function(xhr) {
                    $('#cinput').html('<tr><td colspan="17" class="w3-center w3-text-red">Data load failed</td></tr>');
                    alert('Data load failed. Please check connection and try again.');
                },
                complete: function() {
                    setLoading(false);
                }
            });

        }

        function onDetails(param) {
            var idate = document.getElementById('idate').value;
            var pFLOOR = param;
            var opid = 11;
            $.ajax({
                type: 'POST',
                url: 'ajaxViewMasterNewPRD.php',
                data: {
                    opid: opid,
                    pFLOOR: pFLOOR,
                    idate: idate
                },
                success: function(html) {
                    $('#trProduction').html(html);
                    onProductionTotalFooter();
                }
            });
            $.ajax({
                type: 'POST',
                url: 'ajaxViewMasterNewEFF.php',
                data: {
                    opid: opid,
                    pFLOOR: pFLOOR,
                    idate: idate
                },
                success: function(response) {
                    var data = JSON.parse(response);
                    if (data.totalspentmins !== undefined) {
                        console.log('Total Spent Minutes (All Lines): ' + data.totalspentmins);
                    }
                    if (data.totalproducemins != undefined) {
                        console.log('Total produce Minutes (All Lines): ' + data.totalproducemins);
                    }

                    // Calculate the sum of all the efficiency values
                    var totalEfficiency = 0;
                    var totalCount = 0;

                    // Loop through targetValues and sum the values
                    for (var lineNo in data.targetValues) {
                        if (data.targetValues.hasOwnProperty(lineNo)) {
                            totalEfficiency += parseFloat(data.targetValues[lineNo]); // Add the efficiency value
                            totalCount++; // Increment the totalCount for each lineNo
                        }
                    }

                    // Calculate the average of the efficiencies
                    var averageEfficiency = totalCount > 0 ? (totalEfficiency / totalCount).toFixed(2) : 0; // Make sure it's divided by totalCount

                    // Set the average efficiency value inside the TTargetEff element
                    document.getElementById('TTargetEff').innerText = averageEfficiency; // Set the average v

                    $('#trEfficiency').html(data.html); // Set the HTML

                    //onEfficiencyTotalFooter();

                    // Optionally, you can iterate through efficiencyByHour if needed
                    for (var hour = 8; hour <= 23; hour++) {
                        var elementId = 'Line' + hour + 'Eff'; // Adjust the ID format as needed
                        var hourValue = data.efficiencyByHour[hour] !== undefined ? data.efficiencyByHour[hour] : '0.00';
                        if (document.getElementById(elementId)) {
                            document.getElementById(elementId).innerText = hourValue;
                        }
                    }
                    // Set the final efficiency value in the designated <th> element
                    if (data.final_eff !== undefined) {
                        document.getElementById('LineTotalEff').innerText = data.final_eff; // Update the LineTotalEff
                    }

                }
                /* success: function(response) {
                    var data = JSON.parse(response);

                    // Update the table body
                    $('#trEfficiency').html(data.html);
                    onEfficiencyTotalFooter();

                    // Loop through hours 8 to 23
                    for (var hour = 8; hour <= 23; hour++) {
                        var elementId = 'Line' + hour + 'Eff';
                        var hourValue = data.efficiencyByHour[hour] !== undefined ? data.efficiencyByHour[hour] : '0.00';

                        // Update hourly efficiency
                        if (document.getElementById(elementId)) {
                            document.getElementById(elementId).innerText = hourValue;
                        }
                    }

                    // ? Update total final efficiency
                    if (data.final_eff !== undefined) {
                        document.getElementById('LineTotalEff').innerText = data.final_eff;
                    }

                    // ? Show total spent minutes across all lines
                    if (data.spentminsAllLines !== undefined) {
                        console.log('Total Spent Minutes (All Lines): ' + data.spentminsAllLines);
                        
                        // ?? Optionally show it in the page if you have a placeholder with id="TotalSpentMins"
                        if (document.getElementById('TotalSpentMins')) {
                            document.getElementById('TotalSpentMins').innerText = data.spentminsAllLines;
                        }
                    }
                    if (data.produceminsAllLines !=undefined){
                        console.log('Total produce Minutes (All Lines): ' + data.produceminsAllLines);
                    }
                } */
            });
            /* $.ajax({
                type: 'POST',
                url: 'ajaxViewMasterNewDHU.php',
                data: {
                    opid: opid,
                    pFLOOR: pFLOOR,
                    idate: idate
                },
                success: function(html) {
                    $('#trDHU').html(html);
                    onDHUTotalFooter();
                }
            }); */
            $.ajax({
                type: 'POST',
                url: 'ajaxViewMasterNewDHU.php',
                data: {
                    opid: opid,
                    pFLOOR: pFLOOR,
                    idate: idate
                },
                success: function(response) {

                    var data = JSON.parse(response);

                    $('#trDHU').html(data.html);

                    // Update the hourly DHU values
                    for (var hour = 8; hour <= 23; hour++) {
                        var elementId = 'Line' + hour + 'DHU';
                        if (document.getElementById(elementId)) {
                            var hourValue = data.hourlyDHU[hour] !== undefined ? data.hourlyDHU[hour] : '0.00';
                            document.getElementById(elementId).innerText = hourValue;
                        }
                    }

                    // Update the footer
                    var totalDHU = data.LineTotalDHU.toFixed(2);
                    document.getElementById('LineTotalDHU').innerText = totalDHU;

                    // ? Manually set Target and TTargetDHU to 5.00
                    $("#tblDHU tbody tr").each(function() {
                        $(this).find("td:nth-child(6)").text("5.00"); // Target column (6th column)
                    });
                    document.getElementById('TTargetDHU').innerText = "5.00";
                    onDHUTotalFooter();
                }
            });


        }

        function onTotalFooter() {
            var OPERATOR = 0;
            var LINENO = 0;
            var RUNPO = 0;
            var TARGET = 0;
            var FIT = 0;
            var DIFF = 0;
            var WIP = 0;
            var TEFF = 0;
            var CEFF = 0;
            var DEFECT = 0;
            var DEFECTP = 0.00;
            var REJECT = 0;
            var REJECTP = 0.00;
            var CDHU = 0.00;
            var TDHU = 0.00;
            var TREND = 0;
            var iTEFF = 0;
            var iCEFF = 0;
            var iCDHU = 0;
            var iTDHU = 0;
            var iDEFECTP = 0;
            var iREJECTP = 0;

            $("#tblMaster tr.item").each(function() {
                var lvOPERATOR = parseInt($(this).find("td.OPERATOR").text());
                var lvLINENO = parseInt($(this).find("td.LINENO").text());
                var lvRUNPO = parseInt($(this).find("td.RUNPO").text());
                var lvTARGET = parseInt($(this).find("td.TARGET").text());
                var lvFIT = parseInt($(this).find("td.FIT").text());
                var lvDIFF = parseInt($(this).find("td.DIFF").text());
                var lvWIP = parseInt($(this).find("td.WIP").text());
                var lvTEFF = parseInt($(this).find("td.TEFF").text());
                var lvCEFF = parseInt($(this).find("td.CEFF").text());
                var lvDEFECT = parseInt($(this).find("td.DEFECT").text());
                var lvDEFECTP = parseFloat($(this).find("td.DEFECTP").text());
                var lvREJECT = parseInt($(this).find("td.REJECT").text());
                var lvREJECTP = parseFloat($(this).find("td.REJECTP").text());
                var lvCDHU = parseFloat($(this).find("td.CDHU").text());
                var lvTDHU = parseFloat($(this).find("td.TDHU").text());
                var lvTREND = parseFloat($(this).find("td.TREND").text());
                if (lvOPERATOR != 0) {
                    OPERATOR = OPERATOR + lvOPERATOR;
                };
                if (lvLINENO != 0) {
                    LINENO = LINENO + lvLINENO;
                };
                if (lvRUNPO != 0) {
                    RUNPO = RUNPO + lvRUNPO;
                };
                if (lvTARGET != 0) {
                    TARGET = TARGET + lvTARGET;
                };
                if (lvFIT != 0) {
                    FIT = FIT + lvFIT;
                };
                if (lvDIFF != 0) {
                    DIFF = DIFF + lvDIFF;
                };
                if (lvWIP != 0) {
                    WIP = WIP + lvWIP;
                };
                if (lvTEFF != 0) {
                    TEFF = TEFF + lvTEFF;
                    iTEFF = iTEFF + 1;
                };
                if (lvCEFF != 0) {
                    CEFF = CEFF + lvCEFF;
                    iCEFF = iCEFF + 1;
                };
                if (lvDEFECT != 0) {
                    DEFECT = DEFECT + lvDEFECT;
                };
                if (lvDEFECTP != 0) {
                    DEFECTP = DEFECTP + lvDEFECTP;
                    iDEFECTP = iDEFECTP + 1;
                };
                if (lvREJECT != 0) {
                    REJECT = REJECT + lvREJECT;
                };
                if (lvREJECTP != 0) {
                    REJECTP = REJECTP + lvREJECTP;
                    iREJECTP = iREJECTP + 1;
                };
                if (lvCDHU != 0) {
                    CDHU = CDHU + lvCDHU;
                    iCDHU = iCDHU + 1;
                };
                if (lvTDHU != 0) {
                    TDHU = TDHU + lvTDHU;
                    iTDHU = iTDHU + 1;
                };
                if (lvTREND != 0) {
                    TREND = TREND + lvTREND;
                };
            });
            document.getElementById('OPERATOR').innerText = OPERATOR;
            document.getElementById('LINENO').innerText = LINENO;
            document.getElementById('RUNPO').innerText = RUNPO;
            document.getElementById('TARGET').innerText = TARGET;
            document.getElementById('FIT').innerText = FIT;
            document.getElementById('DIFF').innerText = DIFF;
            document.getElementById('WIP').innerText = WIP;
            document.getElementById('TEFF').innerText = iTEFF > 0 ? (TEFF / iTEFF).toFixed(2) : '0.00';
            document.getElementById('CEFF').innerText = iCEFF > 0 ? (CEFF / iCEFF).toFixed(2) : '0.00';
            document.getElementById('DEFECT').innerText = DEFECT;
            document.getElementById('DEFECTP').innerText = iDEFECTP > 0 ? (DEFECTP / iDEFECTP).toFixed(2) : '0.00';
            document.getElementById('REJECT').innerText = REJECT;
            document.getElementById('REJECTP').innerText = iREJECTP > 0 ? (REJECTP / iREJECTP).toFixed(2) : '0.00';
            document.getElementById('CDHU').innerText = iCDHU > 0 ? (CDHU / iCDHU).toFixed(2) : '0.00';
            document.getElementById('TDHU').innerText = iTDHU > 0 ? (TDHU / iTDHU).toFixed(2) : '0.00';
            document.getElementById('TREND').innerText = TREND;
        }

        function onProductionTotalFooter() {
            var TTarget = 0;
            var Line8 = 0;
            var Line9 = 0;
            var Line10 = 0;
            var Line11 = 0;
            var Line12 = 0;
            var Line13 = 0;
            var Line14 = 0;
            var Line15 = 0;
            var Line16 = 0;
            var Line17 = 0;
            var Line18 = 0;
            var Line19 = 0;
            var Line20 = 0;
            var Line21 = 0;
            var Line22 = 0;
            var Line23 = 0;
            var LineTotal = 0;

            // Iterate through each row in the table
            $("#tblProduction tbody tr").each(function() {
                // Extract values from specific columns
                var lvTTarget = parseInt($(this).find("td:nth-child(6)").text());
                var lvLine8 = parseInt($(this).find("td:nth-child(7)").text());
                var lvLine9 = parseInt($(this).find("td:nth-child(8)").text());
                var lvLine10 = parseInt($(this).find("td:nth-child(9)").text());
                var lvLine11 = parseInt($(this).find("td:nth-child(10)").text());
                var lvLine12 = parseInt($(this).find("td:nth-child(11)").text());
                var lvLine13 = parseInt($(this).find("td:nth-child(12)").text());
                var lvLine14 = parseInt($(this).find("td:nth-child(13)").text());
                var lvLine15 = parseInt($(this).find("td:nth-child(14)").text());
                var lvLine16 = parseInt($(this).find("td:nth-child(15)").text());
                var lvLine17 = parseInt($(this).find("td:nth-child(16)").text());
                var lvLine18 = parseInt($(this).find("td:nth-child(17)").text());
                var lvLine19 = parseInt($(this).find("td:nth-child(18)").text());
                var lvLine20 = parseInt($(this).find("td:nth-child(19)").text());
                var lvLine21 = parseInt($(this).find("td:nth-child(20)").text());
                var lvLine22 = parseInt($(this).find("td:nth-child(21)").text());
                var lvLine23 = parseInt($(this).find("td:nth-child(22)").text());
                var lvLineTotal = parseInt($(this).find("td:nth-child(23)").text());

                // Add values to totals
                if (!isNaN(lvTTarget)) {
                    TTarget += lvTTarget;
                }
                if (!isNaN(lvLine8)) {
                    Line8 += lvLine8;
                }
                if (!isNaN(lvLine9)) {
                    Line9 += lvLine9;
                }
                if (!isNaN(lvLine10)) {
                    Line10 += lvLine10;
                }
                if (!isNaN(lvLine11)) {
                    Line11 += lvLine11;
                }
                if (!isNaN(lvLine12)) {
                    Line12 += lvLine12;
                }
                if (!isNaN(lvLine13)) {
                    Line13 += lvLine13;
                }
                if (!isNaN(lvLine14)) {
                    Line14 += lvLine14;
                }
                if (!isNaN(lvLine15)) {
                    Line15 += lvLine15;
                }
                if (!isNaN(lvLine16)) {
                    Line16 += lvLine16;
                }
                if (!isNaN(lvLine17)) {
                    Line17 += lvLine17;
                }
                if (!isNaN(lvLine18)) {
                    Line18 += lvLine18;
                }
                if (!isNaN(lvLine19)) {
                    Line19 += lvLine19;
                }
                if (!isNaN(lvLine20)) {
                    Line20 += lvLine20;
                }
                if (!isNaN(lvLine21)) {
                    Line21 += lvLine21;
                }
                if (!isNaN(lvLine22)) {
                    Line22 += lvLine22;
                }
                if (!isNaN(lvLine23)) {
                    Line23 += lvLine23;
                }

                if (!isNaN(lvLineTotal)) {
                    LineTotal += lvLineTotal;
                }
            });

            // Update the corresponding cells in the table footer
            document.getElementById('TTarget').innerText = TTarget;
            document.getElementById('Line8').innerText = Line8;
            document.getElementById('Line9').innerText = Line9;
            document.getElementById('Line10').innerText = Line10;
            document.getElementById('Line11').innerText = Line11;
            document.getElementById('Line12').innerText = Line12;
            document.getElementById('Line13').innerText = Line13;
            document.getElementById('Line14').innerText = Line14;
            document.getElementById('Line15').innerText = Line15;
            document.getElementById('Line16').innerText = Line16;
            document.getElementById('Line17').innerText = Line17;
            document.getElementById('Line18').innerText = Line18;
            document.getElementById('Line19').innerText = Line19;
            document.getElementById('Line20').innerText = Line20;
            document.getElementById('Line21').innerText = Line21;
            document.getElementById('Line22').innerText = Line22;
            document.getElementById('Line23').innerText = Line23;
            document.getElementById('LineTotal').innerText = LineTotal;

        }

        /*  function onEfficiencyTotalFooter() {
             var TargetTotal = 0.00;
             // Format the values to always show two decimal places
             var formattedTargetTotal = TargetTotal.toFixed(2);
             // Update the corresponding cells in the table footer
             document.getElementById('TTargetEff').innerText = formattedTargetTotal;
         } */

        function onDHUTotalFooter() {
            // We'll compute averages: sum and count per hour column, then avg = sum/count
            var sum8 = 0, c8 = 0;
            var sum9 = 0, c9 = 0;
            var sum10 = 0, c10 = 0;
            var sum11 = 0, c11 = 0;
            var sum12 = 0, c12 = 0;
            var sum13 = 0, c13 = 0;
            var sum14 = 0, c14 = 0;
            var sum15 = 0, c15 = 0;
            var sum16 = 0, c16 = 0;
            var sum17 = 0, c17 = 0;
            var sum18 = 0, c18 = 0;
            var sum19 = 0, c19 = 0;
            var sum20 = 0, c20 = 0;
            var sum21 = 0, c21 = 0;
            var sum22 = 0, c22 = 0;
            var sum23 = 0, c23 = 0;
            var sumTotal = 0, cTotal = 0;

            // Iterate through each row in the table and accumulate sums and counts
            $("#tblDHU tbody tr").each(function() {
                var lvLine8DHU = parseFloat($(this).find("td:nth-child(7)").text()) || 0;
                var lvLine9DHU = parseFloat($(this).find("td:nth-child(8)").text()) || 0;
                var lvLine10DHU = parseFloat($(this).find("td:nth-child(9)").text()) || 0;
                var lvLine11DHU = parseFloat($(this).find("td:nth-child(10)").text()) || 0;
                var lvLine12DHU = parseFloat($(this).find("td:nth-child(11)").text()) || 0;
                var lvLine13DHU = parseFloat($(this).find("td:nth-child(12)").text()) || 0;
                var lvLine14DHU = parseFloat($(this).find("td:nth-child(13)").text()) || 0;
                var lvLine15DHU = parseFloat($(this).find("td:nth-child(14)").text()) || 0;
                var lvLine16DHU = parseFloat($(this).find("td:nth-child(15)").text()) || 0;
                var lvLine17DHU = parseFloat($(this).find("td:nth-child(16)").text()) || 0;
                var lvLine18DHU = parseFloat($(this).find("td:nth-child(17)").text()) || 0;
                var lvLine19DHU = parseFloat($(this).find("td:nth-child(18)").text()) || 0;
                var lvLine20DHU = parseFloat($(this).find("td:nth-child(19)").text()) || 0;
                var lvLine21DHU = parseFloat($(this).find("td:nth-child(20)").text()) || 0;
                var lvLine22DHU = parseFloat($(this).find("td:nth-child(21)").text()) || 0;
                var lvLine23DHU = parseFloat($(this).find("td:nth-child(22)").text()) || 0;
                var lvLineTotalDHU = parseFloat($(this).find("td:nth-child(23)").text()) || 0;

                if (!isNaN(lvLine8DHU) && lvLine8DHU !== 0) { sum8 += lvLine8DHU; c8++; }
                if (!isNaN(lvLine9DHU) && lvLine9DHU !== 0) { sum9 += lvLine9DHU; c9++; }
                if (!isNaN(lvLine10DHU) && lvLine10DHU !== 0) { sum10 += lvLine10DHU; c10++; }
                if (!isNaN(lvLine11DHU) && lvLine11DHU !== 0) { sum11 += lvLine11DHU; c11++; }
                if (!isNaN(lvLine12DHU) && lvLine12DHU !== 0) { sum12 += lvLine12DHU; c12++; }
                if (!isNaN(lvLine13DHU) && lvLine13DHU !== 0) { sum13 += lvLine13DHU; c13++; }
                if (!isNaN(lvLine14DHU) && lvLine14DHU !== 0) { sum14 += lvLine14DHU; c14++; }
                if (!isNaN(lvLine15DHU) && lvLine15DHU !== 0) { sum15 += lvLine15DHU; c15++; }
                if (!isNaN(lvLine16DHU) && lvLine16DHU !== 0) { sum16 += lvLine16DHU; c16++; }
                if (!isNaN(lvLine17DHU) && lvLine17DHU !== 0) { sum17 += lvLine17DHU; c17++; }
                if (!isNaN(lvLine18DHU) && lvLine18DHU !== 0) { sum18 += lvLine18DHU; c18++; }
                if (!isNaN(lvLine19DHU) && lvLine19DHU !== 0) { sum19 += lvLine19DHU; c19++; }
                if (!isNaN(lvLine20DHU) && lvLine20DHU !== 0) { sum20 += lvLine20DHU; c20++; }
                if (!isNaN(lvLine21DHU) && lvLine21DHU !== 0) { sum21 += lvLine21DHU; c21++; }
                if (!isNaN(lvLine22DHU) && lvLine22DHU !== 0) { sum22 += lvLine22DHU; c22++; }
                if (!isNaN(lvLine23DHU) && lvLine23DHU !== 0) { sum23 += lvLine23DHU; c23++; }
                if (!isNaN(lvLineTotalDHU) && lvLineTotalDHU !== 0) { sumTotal += lvLineTotalDHU; cTotal++; }
            });

            function avg(sum, count) { return count > 0 ? (sum / count).toFixed(2) : '0.00'; }

            document.getElementById('Line8DHU').innerText = avg(sum8, c8);
            document.getElementById('Line9DHU').innerText = avg(sum9, c9);
            document.getElementById('Line10DHU').innerText = avg(sum10, c10);
            document.getElementById('Line11DHU').innerText = avg(sum11, c11);
            document.getElementById('Line12DHU').innerText = avg(sum12, c12);
            document.getElementById('Line13DHU').innerText = avg(sum13, c13);
            document.getElementById('Line14DHU').innerText = avg(sum14, c14);
            document.getElementById('Line15DHU').innerText = avg(sum15, c15);
            document.getElementById('Line16DHU').innerText = avg(sum16, c16);
            document.getElementById('Line17DHU').innerText = avg(sum17, c17);
            document.getElementById('Line18DHU').innerText = avg(sum18, c18);
            document.getElementById('Line19DHU').innerText = avg(sum19, c19);
            document.getElementById('Line20DHU').innerText = avg(sum20, c20);
            document.getElementById('Line21DHU').innerText = avg(sum21, c21);
            document.getElementById('Line22DHU').innerText = avg(sum22, c22);
            document.getElementById('Line23DHU').innerText = avg(sum23, c23);
            document.getElementById('LineTotalDHU').innerText = avg(sumTotal, cTotal);
        }


        function onClear() {
            document.getElementById('idModalDhu').style.display = 'none';
            document.getElementById('idModalEff').style.display = 'none';
            document.getElementById('idModalPRD').style.display = 'none';
            document.getElementById('idModalCOM').style.display = 'none';
            document.getElementById('idModalPSEW').style.display = 'none';
            document.getElementById('idModalPacking').style.display = 'none';
        }

        function onCombine() {

            document.getElementById('idModalCOM').style.display = 'block';

            var rowCount = $('#tblCombine tr').length;
            if (rowCount > 1) {
                $("#trCombine tr").remove();
            }

            var new_row = $("#tblProduction tbody").clone();
            $("#tblCombine tbody").append(new_row.html());

            var new_row = $("#tblEfficiency tbody").clone();
            $("#tblCombine tbody").append(new_row.html());

            var new_row = $("#tblDHU tbody").clone();
            $("#tblCombine tbody").append(new_row.html());


            sortTable();
            rowColor();

        }

        function sortTable() {
            var table, rows, switching, i, x, y, shouldSwitch;
            table = document.getElementById("tblCombine");
            switching = true;
            while (switching) {
                switching = false;
                rows = table.rows;
                for (i = 1; i < (rows.length - 1); i++) {
                    shouldSwitch = false;
                    x = rows[i].getElementsByTagName("TD")[0];
                    y = rows[i + 1].getElementsByTagName("TD")[0];
                    if (x.innerHTML.toLowerCase() > y.innerHTML.toLowerCase()) {
                        shouldSwitch = true;
                        break;
                    }
                }
                if (shouldSwitch) {
                    rows[i].parentNode.insertBefore(rows[i + 1], rows[i]);
                    switching = true;
                }
            }
        }

        function rowColor() {

            var tbl = document.getElementById("trCombine");
            rows = tbl.rows;
            var colours = ['#FFFFFF', '#ffcccc'];
            var group = 3;
            var k = colours.length * group;
            for (var j = 0, jLen = rows.length; j < jLen; j++) {
                rows[j].style.backgroundColor = colours[(j % k) / group | 0];
            }
        }

        function onPadsewing() {
            var opid = 55;
            var idt = document.getElementById('idate').value;
            var pspfl = document.getElementById('mFLOOR').innerHTML;
            pspfl = pspfl.trim();
            if (pspfl.length < 2) {
                alert("Please select floor");
                return;
            }
            $.ajax({
                type: 'POST',
                url: 'ajaxViewMasterPSPRD.php',
                data: {
                    opid: opid,
                    idate: idt,
                    pspfl: pspfl
                },
                success: function(mHTML) {
                    $('#tbdPSEW').html(mHTML);

                }
            });
            document.getElementById('idModalPSEW').style.display = 'block';
        }

        function onPacking() {
            var opid = 58;
            var idt = document.getElementById('idate').value;

            $.ajax({
                type: 'POST',
                url: 'ajaxViewMasterPSPRD.php',
                data: {
                    opid: opid,
                    idate: idt
                },
                success: function(mHTML) {
                    $('#tbdPAC').html(mHTML);
                }
            });

            document.getElementById('idModalPacking').style.display = 'block';
        }
    </script>
</head>

<!-- MainBody -->

<body class="w3-small">
    <!-- Loading overlay -->
    <div id="idLoading">
        <div class="loading-spinner"></div>
        <p class="loading-text">Loading, please wait...</p>
    </div>
    <!-- header -->
    <div class="w3-row  w3-border-bottom w3-pale-red">
        <div class="w3-col s2  w3-center w3-border-right ">
            <a href="initialPage.php">
                <p id="LINENOO">BACK</p>
            </a>
        </div>
        <div class="w3-col s5  w3-center w3-border-right ">
            <p>Daily Sewing Production Status</p>
        </div>
        <div class="w3-col s5  w3-center w3-border-right ">
            <p id="LINENOOO">
                <input type="date" id="idate" name="idate" max="<?php echo date('Y-m-d'); ?>">
                <input type="button" id="btnDisplay" onclick="onDateSelectSewing()" value="Display">
                <input type="button" id="btnCombine" onclick="onCombine()" value="Combine">
                <input type="button" id="btnPadsewing" onclick="onPadsewing()" value="PAD SEWING">
                <input type="button" id="btnPacking" onclick="onPacking()" value="PACKING">
            </p>
        </div>
    </div>
    <!-- End-header -->
    <!-- Div Body part -->
    <div class="w3-row">
        <!-- Container div dataGrid :Start:floor summary-->
        <div class="w3-row" style="overflow-y:scroll;">
            <!-- dataGrid -->
            <table class="w3-table-all  w3-striped w3-hoverable" id="tblMaster">
                <thead>
                    <tr class="w3-light-grey">
                        <th>Floor(no)</th>
                        <th>Running(L)</th>
                        <th>Operator</th>
                        <th>Running(po)</th>
                        <th>TAR(pc)</th>
                        <th>PRD(pc)</th>
                        <th>Trend</th>
                        <th>Diff</th>
                        <th>WIP</th>
                        <th>Effi(t)%</th>
                        <th>Effi(c)%</th>
                        <th>Defect</th>
                        <th>Defect(%)</th>
                        <th>Reject</th>
                        <th>Reject(%)</th>
                        <th>DHU(t)%</th>
                        <th>DHU(c)%</th>
                    </tr>
                </thead>
                <tbody id="cinput">
                </tbody>
                <tfoot>
                    <tr style="color:red;">
                        <th>Total</th>
                        <th id="LINENO"></th>
                        <th id="OPERATOR"></th>
                        <th id="RUNPO"></th>
                        <th id="TARGET"></th>
                        <th id="FIT"></th>
                        <th id="TREND"></th>
                        <th id="DIFF"></th>
                        <th id="WIP"></th>
                        <th id="TEFF"></th>
                        <th id="CEFF"></th>
                        <th id="DEFECT"></th>
                        <th id="DEFECTP"></th>
                        <th id="REJECT"></th>
                        <th id="REJECTP"></th>
                        <th id="TDHU"></th>
                        <th id="CDHU"></th>
                    </tr>
                </tfoot>
            </table>
            <!--End-dataGrid -->
        </div>
        <!--Container div dataGrid :End:floor summary  -->
        <br>
        <!-- Div for details id : idDetails -->
        <div class="w3-row" style="display:none;" id="idDetails">

            <!-- Container div dataGrid :Start:line-hour wise production -->
            <div class="w3-row" style="overflow-y:scroll;">
                <!-- dataGrid -->
                <span class="w3-indigo w3-large"> PRODUCTION : <span id="mFLOOR"></span>
                </span>
                <table class="w3-table-all  w3-striped w3-hoverable" id="tblProduction">
                    <thead>
                        <tr class="w3-light-grey">
                            <th>LineNo</th>
                            <th>Process</th>
                            <th style="display:none;">Sono</th>
                            <th style="display:none;">Buyer</th>
                            <th style="display:none;">Style</th>
                            <th>Target</th>
                            <th>08</th>
                            <th>09</th>
                            <th>10</th>
                            <th>11</th>
                            <th>12</th>
                            <th>13</th>
                            <th>14</th>
                            <th>15</th>
                            <th>16</th>
                            <th>17</th>
                            <th>18</th>
                            <th>19</th>
                            <th>20</th>
                            <th>21</th>
                            <th>22</th>
                            <th>23</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody id="trProduction">
                    </tbody>
                    <tfoot>
                        <tr style="color:red">
                            <th></th>
                            <th>Total:</th>
                            <th id="TTarget"></th>
                            <th id="Line8"></th>
                            <th id="Line9"></th>
                            <th id="Line10"></th>
                            <th id="Line11"></th>
                            <th id="Line12"></th>
                            <th id="Line13"></th>
                            <th id="Line14"></th>
                            <th id="Line15"></th>
                            <th id="Line16"></th>
                            <th id="Line17"></th>
                            <th id="Line18"></th>
                            <th id="Line19"></th>
                            <th id="Line20"></th>
                            <th id="Line21"></th>
                            <th id="Line22"></th>
                            <th id="Line23"></th>
                            <th id="LineTotal"></th>
                        </tr>
                    </tfoot>
                </table>
                <!--End-dataGrid -->
            </div>
            <!--Container div dataGrid :Start:line-hour wise production  -->
            <br>
            <!-- Container div dataGrid :Start:line-hour wise efficiency -->
            <div class="w3-row" style="overflow-y:scroll;">
                <!-- dataGrid -->
                <span class="w3-blue w3-large"> EFFICIENCY : <span id="meFLOOR"></span> </span>
                <table class="w3-table-all  w3-striped w3-hoverable" id="tblEfficiency">
                    <thead>
                        <tr class="w3-light-grey">
                            <th>LineNo</th>
                            <th>Process</th>
                            <th style="display:none;">Sono</th>
                            <th style="display:none;">Buyer</th>
                            <th style="display:none;">Style</th>
                            <th>Target</th>
                            <th>08</th>
                            <th>09</th>
                            <th>10</th>
                            <th>11</th>
                            <th>12</th>
                            <th>13</th>
                            <th>14</th>
                            <th>15</th>
                            <th>16</th>
                            <th>17</th>
                            <th>18</th>
                            <th>19</th>
                            <th>20</th>
                            <th>21</th>
                            <th>22</th>
                            <th>23</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody id="trEfficiency">
                    </tbody>
                    <tfoot>
                        <tr style="color:red">
                            <th></th>
                            <th>Total:</th>
                            <th id="TTargetEff"></th>
                            <th id="Line8Eff"></th>
                            <th id="Line9Eff"></th>
                            <th id="Line10Eff"></th>
                            <th id="Line11Eff"></th>
                            <th id="Line12Eff"></th>
                            <th id="Line13Eff"></th>
                            <th id="Line14Eff"></th>
                            <th id="Line15Eff"></th>
                            <th id="Line16Eff"></th>
                            <th id="Line17Eff"></th>
                            <th id="Line18Eff"></th>
                            <th id="Line19Eff"></th>
                            <th id="Line20Eff"></th>
                            <th id="Line21Eff"></th>
                            <th id="Line22Eff"></th>
                            <th id="Line23Eff"></th>
                            <th id="LineTotalEff"></th>
                        </tr>
                    </tfoot>
                </table>
                <!--End-dataGrid -->
            </div>
            <!--Container div dataGrid :Start:line-hour wise efficiency  -->
            <br>
            <!-- Container div dataGrid :Start:line-hour wise DHU -->
            <div class="w3-row" style="overflow-y:scroll;">
                <!-- dataGrid -->
                <span class="w3-blue w3-large"> DHU : <span id="mdFLOOR"></span> </span>
                <table class="w3-table-all  w3-striped w3-hoverable" id="tblDHU">
                    <thead>
                        <tr class="w3-light-grey">
                            <th>LineNo</th>
                            <th>Process</th>
                            <th style="display:none;">Sono</th>
                            <th style="display:none;">Buyer</th>
                            <th style="display:none;">Style</th>
                            <th>Target</th>
                            <th>08</th>
                            <th>09</th>
                            <th>10</th>
                            <th>11</th>
                            <th>12</th>
                            <th>13</th>
                            <th>14</th>
                            <th>15</th>
                            <th>16</th>
                            <th>17</th>
                            <th>18</th>
                            <th>19</th>
                            <th>20</th>
                            <th>21</th>
                            <th>22</th>
                            <th>23</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody id="trDHU">
                    </tbody>
                    <tfoot>
                        <tr style="color:red">
                            <th></th>
                            <th>DHU:</th>
                            <th id="TTargetDHU"></th>
                            <th id="Line8DHU"></th>
                            <th id="Line9DHU"></th>
                            <th id="Line10DHU"></th>
                            <th id="Line11DHU"></th>
                            <th id="Line12DHU"></th>
                            <th id="Line13DHU"></th>
                            <th id="Line14DHU"></th>
                            <th id="Line15DHU"></th>
                            <th id="Line16DHU"></th>
                            <th id="Line17DHU"></th>
                            <th id="Line18DHU"></th>
                            <th id="Line19DHU"></th>
                            <th id="Line20DHU"></th>
                            <th id="Line21DHU"></th>
                            <th id="Line22DHU"></th>
                            <th id="Line23DHU"></th>
                            <th id="LineTotalDHU"></th>
                        </tr>
                    </tfoot>
                </table>
                <!--End-dataGrid -->
            </div>


            <!--Container div dataGrid :Start:line-hour wise DHU -->
            <br>

            <!--double click modal For DHU -->
            <div id="idModalDhu" class="w3-modal">
                <div class="w3-modal-content">
                    <!-- Container DHU Hyperlink -->
                    <span onclick="onClear()" class="w3-button w3-display-topright">&times;</span> <br><br>
                    <div class="w3-row" style="overflow-y:scroll;overflow-x:scroll;">
                        <table class="w3-table-all  w3-striped w3-small w3-hoverable" id="tblDHUModal">
                            <thead>
                                <tr class="w3-light-grey">
                                    <th>Date</th>
                                    <th>LineNo</th>
                                    <th>Buyer</th>
                                    <th>Style</th>
                                    <th>Product Type</th>
                                    <th style="display:none;">Defect Code</th>
                                    <th>Defect Name</th>
                                    <th>Total</th>
                                    <th>%</th>
                                </tr>
                            </thead>
                            <tbody id="trDHUModal">
                            </tbody>
                            <tfoot>
                                <tr style="color:red;">
                                    <th id=""></th>
                                    <th id=""></th>
                                    <th id=""></th>
                                    <th id=""></th>
                                    <th id=""></th>
                                    <th id="" style="display:none;"></th>
                                    <th id=""></th>
                                    <th id="DFTOT"></th>
                                    <th id=""></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <!--End-dataGrid -->
                </div>
            </div>
            <!--END - double click modal For DHU -->
            <br>
            <!--double click modal For EFF -->
            <div id="idModalEff" class="w3-modal">
                <div class="w3-modal-content">
                    <div class="w3-row">
                        <div class="w3-col s8 "> <span id="mIdModalEffLine" class="w3-display-topleft" style="font-weight:bold;color:Blue;"> </span> </div>
                        <div class="w3-col s4 "> <span onclick="onClear()" class="w3-button w3-display-topright">&times;</span> <br><br>
                        </div>
                    </div>
                    <div class="w3-row" style="overflow-y:scroll;">
                        <!-- dataGrid -->
                        <table class="w3-table-all w3-striped w3-hoverable w3-small w3-bordered " id="tblEffModal">
                            <thead>
                                <tr class="w3-light-grey">
                                    <th style="display:none;">LineNo</th>
                                    <th style="display:none;">Buyer</th>
                                    <th style="display:none;">Style</th>
                                    <th>Date(dmy)</th>
                                    <th>09</th>
                                    <th>10</th>
                                    <th>11</th>
                                    <th>12</th>
                                    <th>13</th>
                                    <th>15</th>
                                    <th>16</th>
                                    <th>17</th>
                                    <th>18</th>
                                    <th>19</th>
                                    <th>20</th>
                                    <th>21</th>
                                    <th>22</th>
                                    <th>23</th>
                                    <th>Total%</th>
                                    <th>Qty</th>
                                    <th>Min</th>
                                    <th>MP</th>
                                    <th>SMV</th>
                                </tr>
                            </thead>
                            <tbody id="trEffModal">
                            </tbody>
                        </table>
                        <!--End-dataGrid -->
                    </div>
                    <!--End-Container Efficiency Hyperlink  -->
                </div>
            </div>
            <!--double click modal For EFF -->
            <br>
            <!--double click modal For PRD -->
            <div id="idModalPRD" class="w3-modal">
                <div class="w3-modal-content">
                    <!-- Container PRD Hyperlink -->
                    <div class="w3-row">
                        <div class="w3-col s8 "> <span id="mIdModalPRDLine" class="w3-display-topleft" style="font-weight:bold;color:Blue;"> </span> </div>
                        <div class="w3-col s4 "> <span onclick="onClear()" class="w3-button w3-display-topright">&times;</span> <br><br>
                        </div>
                    </div>
                    <div class="w3-row" style="overflow-y:scroll;">
                        <!-- dataGrid -->
                        <table class="w3-table-all w3-striped w3-hoverable w3-small w3-bordered " id="tblPRDModal">
                            <thead>
                                <tr class="w3-light-grey">
                                    <th>Date</th>
                                    <th>LineNo</th>
                                    <th>Sono</th>
                                    <th>Buyer</th>
                                    <th>Style</th>
                                    <th>Product Type</th>
                                    <th>Color</th>
                                    <th>Checked</th>
                                    <th>Ok</th>
                                    <th>Defect</th>
                                    <th>Reject</th>
                                </tr>
                            </thead>
                            <tbody id="trPRDModal">
                            </tbody>
                        </table>
                        <!--End-dataGrid -->
                    </div>
                    <br><br>
                    <div class="w3-row" style="overflow-y:scroll;">
                        <span class="w3-small">Size:Wise Details:</span>
                        <input id="myInputSize" type="text" placeholder="Search..">
                        <!-- dataGrid -->
                        <table class="w3-table-all w3-striped w3-hoverable w3-small w3-bordered " id="tblPRDModalExt">
                            <thead>
                                <tr class="w3-light-blue">
                                    <th>Date</th>
                                    <th>LineNo</th>
                                    <th>Sono</th>
                                    <th>Buyer</th>
                                    <th>Style</th>
                                    <th>Product Type</th>
                                    <th>Color</th>
                                    <th class="w3-deep-orange">Size</th>
                                    <th>Checked</th>
                                    <th>Ok</th>
                                    <th>Defect</th>
                                    <th>Reject</th>
                                </tr>
                            </thead>
                            <tbody id="trPRDModalExt">
                            </tbody>
                        </table>
                        <!--End-dataGrid -->
                    </div>
                    <!--End-Container PRD Hyperlink  -->
                </div>
            </div>
            <!--double click modal For PRD -->
            <!--double Combine report -->
            <div id="idModalCOM" class="w3-modal">
                <div class="w3-modal-content">
                    <!-- Container PRD Hyperlink -->
                    <div class="w3-row">
                        <!-- <div class="w3-col s8 w3-display-topleft"> <span 
                                style="font-weight:bold;color:Blue;"> COMBIN</span> </div> -->
                        <div class="w3-col s8 w3-display-topleft w3-text-blue">
                            <p> Production Report:</p>
                        </div>
                        <div class="w3-col s4 "> <span onclick="onClear()" class="w3-button w3-display-topright" style="font-weight:bold;color:Red;">&times;</span> <br><br>
                        </div>
                    </div>
                    <!-- dataGrid -->
                    <div class="w3-row" style="overflow-y:scroll;">
                        <table class="w3-table-all  w3-striped w3-hoverable" id="tblCombine">
                            <thead>
                                <tr class="w3-light-grey">
                                    <th>LineNo</th>
                                    <th>Process</th>
                                    <th style="display:none;">Sono</th>
                                    <th style="display:none;">Buyer</th>
                                    <th style="display:none;">Style</th>
                                    <th>Target</th>
                                    <th>08</th>
                                    <th>09</th>
                                    <th>10</th>
                                    <th>11</th>
                                    <th>12</th>
                                    <th>13</th>
                                    <th>14</th>
                                    <th>15</th>
                                    <th>16</th>
                                    <th>17</th>
                                    <th>18</th>
                                    <th>19</th>
                                    <th>20</th>
                                    <th>21</th>
                                    <th>22</th>
                                    <th>23</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody id="trCombine">
                            </tbody>
                        </table>
                    </div>
                    <!--End-dataGrid -->
                </div>
            </div>
            <!--double Combine report -->

            <!--double PAD Sewing report -->
            <div id="idModalPSEW" class="w3-modal">
                <div class="w3-modal-content">
                    <!-- Container PRD Hyperlink -->
                    <div class="w3-row">
                        <div class="w3-col s8 w3-display-topleft w3-text-blue">
                            <p>PAD Sewing Report:</p>
                        </div>
                        <div class="w3-col s4 "> <span onclick="onClear()" class="w3-button w3-display-topright" style="font-weight:bold;color:Red;">&times;</span> <br><br>
                        </div>
                    </div>
                    <!-- dataGrid -->
                    <div class="w3-row" style="overflow-y:scroll;">
                        <table class="w3-table-all  w3-striped w3-hoverable" id="tblPSEW">
                            <thead>
                                <tr class="w3-light-grey">
                                    <th>LineNo</th>
                                    <th>Process</th>
                                    <th style="display:none;">Sono</th>
                                    <th style="display:none;">Buyer</th>
                                    <th style="display:none;">Style</th>
                                    <th style="display:none;">Target</th>
                                    <th>08</th>
                                    <th>09</th>
                                    <th>10</th>
                                    <th>11</th>
                                    <th>12</th>
                                    <th>13</th>
                                    <th>14</th>
                                    <th>15</th>
                                    <th>16</th>
                                    <th>17</th>
                                    <th>18</th>
                                    <th>19</th>
                                    <th>20</th>
                                    <th>21</th>
                                    <th>22</th>
                                    <th>23</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody id="tbdPSEW">
                            </tbody>
                        </table>
                    </div>
                    <!--End-dataGrid -->
                </div>
            </div>
            <!--double PAD Sewing report -->

            <!--  packing -->

            <div id="idModalPacking" class="w3-modal">
                <div class="w3-modal-content">
                    <!-- Container PRD Hyperlink -->
                    <div class="w3-row">
                        <div class="w3-col s8 w3-display-topleft w3-text-blue">
                            <p>PACKING Report:</p>
                        </div>
                        <div class="w3-col s4 "> <span onclick="onClear()" class="w3-button w3-display-topright" style="font-weight:bold;color:Red;">&times;</span> <br><br>
                        </div>
                    </div>
                    <!-- dataGrid -->
                    <div class="w3-row" style="overflow-y:scroll;">
                        <table class="w3-table-all  w3-striped w3-hoverable" id="tblPAC">
                            <thead>
                                <tr class="w3-light-grey">
                                    <th>LineNo</th>
                                    <th>Process</th>
                                    <th style="display:none;">Sono</th>
                                    <th style="display:none;">Buyer</th>
                                    <th style="display:none;">Style</th>
                                    <th style="display:none;">Target</th>
                                    <th>08</th>
                                    <th>09</th>
                                    <th>10</th>
                                    <th>11</th>
                                    <th>12</th>
                                    <th>13</th>
                                    <th>14</th>
                                    <th>15</th>
                                    <th>16</th>
                                    <th>17</th>
                                    <th>18</th>
                                    <th>19</th>
                                    <th>20</th>
                                    <th>21</th>
                                    <th>22</th>
                                    <th>23</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody id="tbdPAC">
                            </tbody>
                        </table>
                    </div>
                    <!--End-dataGrid -->
                </div>
            </div>

        </div>
        <!-- End- Div for details id : idDetails -->
    </div>
    <!-- Div Body part -->
</body>
<!-- End-MainBody -->

</html>