<?php
session_start();
include 'config.php';
// updated
/* $sql = "SELECT id, RECIPIENT, LINENO, MESSAGE FROM line_issues ORDER BY id DESC LIMIT 1;";
$result = mysqli_query($db, $sql);

if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $line_issue_LINENO = $row["LINENO"];
        $line_issue_MESSAGE = $row["MESSAGE"];
        $line_issue_RECIPIENT = $row["RECIPIENT"];
    }
} */
// updated
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DashBoard</title>
    <link rel="stylesheet" type="text/css" href="css/w3.css">
    </link>
    <link rel="stylesheet" type="text/css" href="css/mycss.css">
    </link>
    <!-- Not to save previous code Browser  -->
    <!-- <link rel="stylesheet" href="css/viewKpi.css?v=<?= time(); ?>"> -->
        <link rel="stylesheet" href="css/tv.css">


    <!-- Bootstrap CDN link -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <script src="jquery.min.js"></script>

    <style>
        /* ensure back button fills header and remove adjacent border like viewKpiup.php */
        .row.mx-0.fw-bold.w3-pink .col-1 {
            padding: 0;
        }

        .row.mx-0.fw-bold.w3-pink .col-1.border-end {
            border-right: none;
        }

        .kpi-back-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            padding: 0.6rem 0.8rem;
            background: #0b5ed7;
            color: white !important;
            border: 2px solid #0b5ed7 !important;
            border-radius: 0 !important;
            text-decoration: none !important;
            cursor: pointer;
            transition: 0.15s ease-in-out;
            box-sizing: border-box;
            font-size: x-large;
        }

        .kpi-back-btn i {
            margin-right: 8px;
        }

        .kpi-back-btn:hover {
            background: #ffffff;
            color: #0b5ed7 !important;
        }
    </style>    <!-- Javascript -->
    <script type="text/javascript">
        function updateSelectedLines(selectedLines) {
            let currentIndex = 0;

            function rotateLines() {
                if (currentIndex < selectedLines.length) {
                    const currentLine = selectedLines[currentIndex];

                    // Continuous updates every 7 seconds for the current line
                    const intervalId = setInterval(function() {
                        onKpiView(currentLine);
                    }, 7000);

                    // Move to the next line after 90 seconds
                    setTimeout(function() {
                        clearInterval(intervalId); // Stop the continuous updates
                        currentIndex++;
                        rotateLines(); // Rotate to the next line
                    }, 30000); // 90 seconds
                } else {
                    // If all lines are processed, start over
                    currentIndex = 0;
                    rotateLines();
                }
            }

            // Initial call to start updating lines
            rotateLines();
        }

        // Example usage after clicking "Save Changes"
        $(document).ready(function() {
            // Assuming selectedLines is an array containing line numbers
            const selectedLines = <?php echo json_encode($_SESSION['selectedLines']); ?>;

            if (selectedLines && selectedLines.length > 0) {
                updateSelectedLines(selectedLines);
            } else {
                console.error('No selected lines to update.');
            }
        });

        function onKpiView(param) {
            var opid = param;
            $.ajax({
                type: 'POST',
                url: 'ajaxKpiViewup.php',
                data: 'opid=' + opid,
                success: function(data) {
                    var myObj = JSON.parse(data);
                    document.getElementById("LINENO").innerText = myObj.LINENO;
                    document.getElementById("BUYER").innerText = myObj.BUYER;
                    document.getElementById("STYLE").innerText = myObj.STYLE;
                   if (myObj.MAXSONO) {
                        document.getElementById("SONO").innerText = myObj.MAXSONO;
                    } else {
                        document.getElementById("SONO").innerText = myObj.SONO;
                    }
                    document.getElementById("TARGET").innerText = myObj.TARGET;
                    document.getElementById("DAYTARGET").innerText = myObj.DAYTARGET;
                    document.getElementById("OPERATOR").innerText = myObj.OPERATOR;
                    //document.getElementById("HELPER").innerText = myObj.HELPER;
                    document.getElementById("ACTUAL").innerText = myObj.ACTUAL;
                    document.getElementById("DTIME").innerText = myObj.DTIME;
                    document.getElementById("TEFF").innerText = myObj.TEFF;
                    document.getElementById("EFF").innerText = myObj.EFF;
                    document.getElementById('tminu').innerText = myObj.TMINU;
                    document.getElementById("TREND").innerText = myObj.TREND;
                    document.getElementById("DHU").innerText = myObj.DHU;

                    var dhuValue = parseFloat(myObj.DHU);
                    if (dhuValue > 5) {
                        // Set the font color to red
                        document.getElementById("DHU").style.color = "#f44336";
                    } else {
                        // Set the default font color
                        document.getElementById("DHU").style.color = ""; // or use any other default color
                    }

                    document.getElementById("WIPTOTAL").innerText = myObj.WIPTOTAL;
                    var tar = parseInt(document.getElementById("TARGET").innerText);
                    var act = parseInt(document.getElementById("ACTUAL").innerText);
                    var vac = Math.abs(tar - act)
                    document.getElementById("VARIANCE").innerText = vac;
                    if (tar > act) {
                        //document.getElementById("ACTUAL_S").style.backgroundImage = "url('image/down.png')"; 
                        document.getElementById('ACTUAL_S').innerText = '▼';
                        document.getElementById('VARIANCE_S').innerText = '▼';
                        document.getElementById('ACTUAL_S').style.color = "red";
                        document.getElementById('VARIANCE_S').style.color = "red";
                    } else if (act > tar) {
                        document.getElementById('ACTUAL_S').innerText = '▲';
                        document.getElementById('VARIANCE_S').innerText = '▲';
                        document.getElementById('ACTUAL_S').style.color = "green";
                        document.getElementById('VARIANCE_S').style.color = "green";
                    }
                    $lvE = parseInt((myObj.EFF).slice(0, -1));
                    $lvT = parseInt((myObj.TEFF).slice(0, -1));
                    if ($lvE >= $lvT) {
                        if ($('#EFF').hasClass('w3-text-red')) {
                            $('#EFF').removeClass('w3-text-red');
                            $('#EFF').addClass('w3-text-green');
                        } else {
                            $('#EFF').addClass('w3-text-green');
                        }

                    } else {
                        if ($('#EFF').hasClass('w3-text-green')) {
                            $('#EFF').removeClass('w3-text-green');
                            $('#EFF').addClass('w3-text-red');
                        } else {
                            $('#EFF').addClass('w3-text-red');
                        }
                    }

                }
            });
            $.ajax({
                type: 'POST',
                url: 'ajaxKpiViewup2.php',
                data: 'opid=' + opid,
                success: function(defect) {
                    console.log("Received Data:", defect);
                    var myObj = JSON.parse(defect);

                    var content = ''; // Initialize an empty string to hold the content

                    // Check if 'results' exists and is an array
                    if (myObj.results && Array.isArray(myObj.results)) {
                        myObj.results.forEach(function(item) {
                            var resultNumber = parseFloat(item.result); // Change 'percentage' to 'result'

                            // Check if the result is a valid number
                            if (!isNaN(resultNumber)) {
                                var formattedResult = resultNumber.toFixed(2); // Format the result to 2 decimal places

                                // Add leading zero if the result is less than 10
                                if (resultNumber < 10) {
                                    formattedResult = '0' + formattedResult;
                                }

                                // Append the name and formatted result to the content string
                                content += item.name + ': ' + formattedResult + '%<br>'; // Change 'percentage' to 'result'
                            } else {
                                console.error("Invalid result value:", item.result); // Log the result error if invalid
                            }
                        });

                        // Set the formatted content in the HTML element
                        document.getElementById("card-content").innerHTML = content;
                    } else {
                        console.error("Results is not an array or is missing");
                    }
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error:", status, error);
                }
            });        }
    </script>

</head>

<body style="background-color: black;">
    <!-- MainBody starts-->
    <div class="container-fluid px-0">
        <!-- header starts -->
        <div class="row mx-0 fw-bold w3-pink border-bottom">
            <div class="col-1 border-end text-center">
                   <a href="initialPage.php" class="kpi-back-btn">
                    <i class="fa-solid fa-arrow-left" style="border: none;"></i> Back
                </a>
            </div>
            <div class="col-2 border-end text-center">
                <p id="LINENO" class="custom-text my-1">TEST</p>
            </div>
            <div class="col-2 border-end text-center">
                <p id="BUYER" class="custom-text my-1">TEST</p>
            </div>
            <div class="col-4 border-end text-center">
                <p id="STYLE" class="custom-text my-1">TEST</p>
            </div>
            <div class="col-2 border-end text-center">
                <p id="SONO" class="custom-text my-1">TEST</p>
            </div>
            <div class="col-1 border-end text-center">
                <p id="DTIME" class="custom-text my-1">0.00</p>
            </div>
        </div>
        <!-- header ends -->
        <!-- Div Body part starts-->
        <div class="row mx-0 prac shadow">
            <!--left d-grid gap-2-->
            <div class="col-4 bg-dark border-end text-light d-grid gap-2">
                 <!--left-PART 1-->
                 <div class="row ps-3" style="background-color:rgb(24,24,24);">
                    <!-- Production row -->
                    <div class="row text-left">
                        <span class="p-text">PRODUCTION</span>
                    </div>

                    <!-- Target row -->
                    <div class="row align-items-center">
                        <div class="col-5 text-start" style="padding-left: 0; padding-right: 0; margin-left: 0; margin-right: 0;">
                            <span class="p-text1">Target</span>
                        </div>
                        <div class="col-6 text-end" style="padding-left: 0; padding-right: 0; margin-left: 0; margin-right: 0;">
                            <span id="TARGET" class="w3-tag production-value" style="background-color:rgb(24,24,24);">000</span>
                        </div>
                        <div class="col-1 text-start" style="padding-left: 0; padding-right: 0; margin-left: 0; margin-right: 0;">
                            <span class="icon-text" style="color: rgb(24,24,24);">0</span>
                        </div>
                    </div>

                    <!-- Actual row -->
                    <div class="row align-items-center">
                        <div class="col-5 text-start" style="padding-left: 0; padding-right: 0; margin-left: 0; margin-right: 0;">
                            <span class="p-text1">Actual</span>
                        </div>
                        <div class="col-6 text-end" style="padding-left: 0; padding-right: 0; margin-left: 0; margin-right: 0;">
                            <span id="ACTUAL" class="w3-tag production-value" style="background-color:rgb(24,24,24);">610</span>
                        </div>
                        <div class="col-1 text-start" style="padding-left: 0; padding-right: 0; margin-left: 0; margin-right: 0;">
                            <span id="ACTUAL_S" class="icon-text" style="height: 100%">?</span>
                        </div>
                    </div>

                    <!-- Variance row -->
                    <div class="row align-items-center">
                        <div class="col-5 text-start" style="padding-left: 0; padding-right: 0; margin-left: 0; margin-right: 0;">
                            <span class="p-text1">Variance</span>
                        </div>
                        <div class="col-6 text-end" style="padding-left: 0; padding-right: 0; margin-left: 0; margin-right: 0;">
                            <span id="VARIANCE" class="w3-tag production-value" style="background-color:rgb(24,24,24);">1</span>
                        </div>
                        <div class="col-1 text-start" style="padding-left: 0; padding-right: 0; margin-left: 0; margin-right: 0;">
                            <span id="VARIANCE_S" class="icon-text" style="height: 100%">?</span>
                        </div>
                    </div>
                </div>
                <!--End-left-PART 1-->

                <!--left-PART 2-->
                <div class="row  ps-3" style="background-color:rgb(24,24,24);">
                    <div class="row text-left">
                        <span class="p-text">DAY TARGET</span>
                    </div>
                    <div class="row">
                        <span id="DAYTARGET" class="production-value text-center">1000</span>
                    </div>
                </div>
                <!--left-PART 2-->
                <!--left-PART 3-->
                <div class="row  ps-3" style="background-color:rgb(24,24,24);">
                    <div class="row">
                        <div class="row px-2 text-left">
                            <span class="p-text">MANPOWER</span>
                        </div>
                        <div class="col text-center">
                            <span id="OPERATOR" class="w3-tag production-value" style="background-color:rgb(24,24,24);">
                                20</span>
                        </div>
                        <!-- <div class="col-6 text-center">
                                <span id="HELPER" class="w3-tag production-value" style="background-color:rgb(24,24,24);">
                                    8</span>
                            </div> -->
                    </div>
                </div>
                <!--left-PART 3-->
            </div>
            <!--End-left-->
            <!--middle-->
            <div class="col-4 bg-dark border-end  text-light d-grid gap-2">
                <div class="row px-2" style="background-color:rgb(24,24,24);">
                    <div class="row text-left">
                        <span class="p-text">PRODUCTION TREND</span>
                        <span id="tminu" class="p-text ">7 PM</span>
                    </div>
                    <div class="row">
                        <span id="TREND" class="text-center custom-font ">980</span>
                    </div>
                </div>
                <div class="row px-2 " style="background-color:rgb(24,24,24);">
                    <div class="row text-left">
                        <span class="p-text">TARGET EFFICIENCY</span>
                    </div>
                    <div class="row">
                        <span id="TEFF" class="text-center custom-font">00.0%</span>
                    </div>
                </div>
                <div class="row px-2" style="background-color:rgb(24,24,24);">
                    <div class="row text-left">
                        <span class="p-text">ACTUAL EFFICIENCY</span>
                    </div>
                    <div class="row">
                        <span id="EFF" class="text-center custom-font">00.0%</span>
                    </div>
                </div>
            </div>
            <!--End-middle-->
            <!--right-->
            <div class="col-4 border-end bg-dark text-light d-grid gap-2">
                <div class="row" style="background-color:rgb(24,24,24);">
                    <div class="row">
                        <span class="p-text">DHU%</span>
                    </div>
                    <div class="row">
                        <span id="DHU" class="text-center custom-font ">00.0%</span>
                    </div>
                </div>
                <div class="row" style="background-color:rgb(24,24,24);">
                    <div class="row">
                        <span class="p-text">WIP TOTAL</span>
                    </div>
                    <div class="row">
                        <span id="WIPTOTAL" class="text-center custom-font ">0000</span>
                    </div>
                </div>
                <div class="row" style="background-color:rgb(24,24,24);">
                    <!-- Show Issues Card -->
                    <!--  <div class="card mb-3"  style="background-color:rgb(24,24,24);">
                            <div class="card-header p-text">LINE ISSUES</div>
                            <div class="card-body">
                                <h5 class="card-title text-danger text-center custom-font">LINE: <?php echo $line_issue_LINENO ?? ''; ?> </h5>
                                <p class="card-text fs-3 text-center"> <?php echo $line_issue_MESSAGE ?? ''; ?> </p>
                            </div>
                            <div class="card-footer text-muted">
                                Reported by: <?php echo $line_issue_RECIPIENT ?? ''; ?>
                            </div>
                        </div> -->
                    <div class="card mb-3" style="background-color:rgb(24,24,24);">
                        <div class="card-header p-text">TOP 3 DEFECT</div>
                        <div class="card-body" style="text-align: right;">
                            <p id="card-content"></p>
                            <!-- <p style="font-size: 29px;">Ground color Visible(114): 16.67%</p> -->
                        </div>
                        <div class="card-footer text-muted" style="text-align: right;">
                            Developed by: Purbani Group IT.
                        </div>
                    </div>
                </div>
            </div>
            <!--End-right-->
        </div>
        <!-- Div Body part ends-->
    </div>
    <!-- MainBody ends-->
    <!-- Bootstrap CDN link -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous"></script>

</body>
</html>