<?php
session_start();
$lineNo = $_SESSION['lineNo'];
$USERIDNEW = $_SESSION['USERIDNEW'];
$prdty = $_SESSION['prdty'];

// Include the database connection (make sure to use $db from config.php)
include 'config.php';

// Query to check if the logged-in user exists in the date_show_user table
$user_id = $_SESSION['USERIDNEW'];
$result = $db->query("SELECT * FROM date_show_user WHERE user_id = '$user_id'");

// Check if the user exists in the table
$userExists = $result->num_rows > 0; // If user exists, $userExists will be true
?>
<?php
// $result = $db->query($sql) ;
$date = date('d-m-Y');
if (isset($_POST['submit'])) {
    $_SESSION['sono'] = $_POST['submit'];
}
?>
<!DOCTYPE html>
<html>

<head>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="css/w3.css">
    <!-- FontAwesome for dropdown icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <!-- Bootstrap JS and dependencies -->
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js"></script>
    <script type="text/javascript" src="jquery.min.js"></script>
    <script language="javascript" type="text/javascript">

        $(function () {
            var userId = $("#idUSERIDNEW").text().trim();
            if (userId !== "sa" && !<?php echo $userExists ? 'true' : 'false'; ?>) {
                // If the user is not 'sa' and doesn't exist in the database, hide the date picker
                $("#datePicker").parent().hide(); // Hide the parent div of date picker
            }

            onDateLoad(); // Load the date when the page loads
            onGridLoad(); // Load the grid (and later populate SONO dropdown)
            onLoadMessage();

            $("#lineInTbl tbody").click(function (e) {
                var $tr = $(e.target).closest('tr');
                // Only proceed if the clicked row is visible (not hidden by filter)
                if ($tr.css('display') !== 'none') {
                    rowId = ($tr).attr("id");
                    var Row = document.getElementById(rowId);
                    var Cells = Row.getElementsByTagName("td");
                    var mSONO = Cells[1].innerText;
                    var mBUYER = Cells[2].innerText;
                    var mSTYLE = Cells[3].innerText;
                    var mCOLOR = Cells[4].innerText;
                    var mPROTYPE = Cells[7].innerText;
                    var OPPID = 32;
                    var mLINE = document.getElementById("idLINENUM").innerText;
                    var mUID = document.getElementById("idUSERIDNEW").innerText;
                    var PRDTY = document.getElementById("idpty").innerText;

                    // Get the selected date from the date picker
                    var selectedDate = $("#datePicker").val();

                    // If a date is selected, format it. If not, use the current date.
                    if (selectedDate) {
                        var dateParts = selectedDate.split("-");
                        var formattedDate = dateParts[2] + '-' + dateParts[1] + '-' + dateParts[0];
                    } else {
                        var formattedDate = ""; // Empty date, which will trigger the server to use the current date
                    }

                    $.ajax({
                        type: 'POST',
                        url: 'ajaxLineIn.php',
                        data: {
                            OPPID: OPPID,
                            SONO: mSONO,
                            BUYER: mBUYER,
                            STYLE: mSTYLE,
                            COLOR: mCOLOR,
                            LINE: mLINE,
                            UID: mUID,
                            PRDTY: PRDTY,
                            P_PRO_TYPE: mPROTYPE,
                            SELECTED_DATE: formattedDate
                        },
                        success: function (html) {
                            window.location.href = "lineOutType.php"; // Redirect after success
                        }
                    });
                }
            });
        });

        // Populate SONO filter dropdown with distinct values from current table rows
        function populateSonoFilter() {
            var sonoSet = new Set();
            $('#lineInTbl tbody tr').each(function () {
                var sono = $(this).find('td').eq(1).text().trim();
                if (sono) sonoSet.add(sono);
            });
            var $select = $('#sonoFilterSelect');
            $select.empty();
            $select.append('<option value="">Show All</option>');
            Array.from(sonoSet).sort().forEach(function (sono) {
                $select.append('<option value="' + sono + '">' + sono + '</option>');
            });
        }

        // Apply filter based on selected SONO
        function filterTableBySono() {
            var selectedSono = $('#sonoFilterSelect').val();
            var totalQty = 0;
            $('#lineInTbl tbody tr').each(function () {
                var $row = $(this);
                var rowSono = $row.find('td').eq(1).text().trim();
                if (selectedSono === "" || rowSono === selectedSono) {
                    $row.show();
                    var qty = parseFloat($row.find('td').eq(6).text()) || 0;
                    totalQty += qty;
                } else {
                    $row.hide();
                }
            });
            $('#totalQty').text(Math.round(totalQty));
        }

        function onGridLoad() {
            var OPPID = 31;
            var totalQty = 0;
            $.ajax({
                type: 'POST',
                url: 'ajaxLineIn.php',
                data: 'OPPID=' + OPPID,
                success: function (html) {
                    $('#tLineIn').html(html);
                    // Populate SONO dropdown and attach filter event
                    populateSonoFilter();
                    // Recalculate total
                    $('#lineInTbl tbody tr').each(function () {
                        var qty = parseFloat($(this).find('td').eq(6).text()) || 0;
                        totalQty += qty;
                    });
                    $('#totalQty').text(Math.round(totalQty));
                    // Trigger initial filter (shows all)
                    filterTableBySono();
                }
            });
        }

        function onMYBOX() {
            var VTYP = (document.getElementById('idpty').innerText).trim();
            var VBUDAT = document.getElementById("BUDAT").innerText;
            var VLINE = document.getElementById("idLINENUM").innerText;
            var opid = '';
            if (VTYP == 'SEWING') {
                opid = 3;
            } else if (VTYP == 'FINISHING') {
                opid = 4;
            } else if (VTYP == 'PACKING') {
                opid = 41;
            }

            $.ajax({
                type: 'POST',
                url: 'ajaxLineIn.php',
                data: {
                    OPPID: opid,
                    VBUDAT: VBUDAT,
                    VLINE: VLINE
                },
                success: function (html) {
                    $('#tblmyBOXBody').html(html);
                }
            });
            document.getElementById('id02').style.display = 'block';
        }

        function onMSG() {
            document.getElementById('id03').style.display = 'block';
        }

        function openCity(cityName) {
            var i;
            var x = document.getElementsByClassName("city");
            for (i = 0; i < x.length; i++) {
                x[i].style.display = "none";
            }
            document.getElementById(cityName).style.display = "block";
        }

        function onSendMessage() {
            var optyp = document.getElementById("idpty").innerText;
            var usrid = document.getElementById("idUSERIDNEW").innerText;
            var msgbd = document.getElementById("idMsgBody").value;
            var msglen = msgbd.length;
            var opid = 5;
            if (msglen == 0) {
                alert("Message box is empty.");
                return;
            }
            $.ajax({
                type: 'POST',
                url: 'ajaxLineIn.php',
                data: {
                    OPPID: opid,
                    OTYPE: optyp,
                    LOGID: usrid,
                    MSGDT: msgbd
                },
                success: function (msg) {
                    alert(msg);
                    onLoadMessage();
                }
            });
        }

        function onMsgHistory() {
            alert('Underconstruction');
        }

        function onDateLoad() {
            var opid = 6;
            $.ajax({
                type: 'POST',
                url: 'ajaxLineIn.php',
                data: { OPPID: opid },
                success: function (rdate) {
                    var myDate = rdate;
                    var chunks = myDate.split('-');
                    var formattedDate = chunks[2] + '-' + chunks[1] + '-' + chunks[0];
                    gvCurrDate = chunks[1] + '/' + chunks[0] + '/' + chunks[2];
                    var idateEl = document.getElementById("idate");
                    if (idateEl) idateEl.value = formattedDate;
                    var dp = document.getElementById("datePicker");
                    if (dp) dp.value = formattedDate;
                }
            });
        }

        function onLoadMessage() {
            var OPPID = 7;
            $.ajax({
                type: 'POST',
                url: 'ajaxLineIn.php',
                data: 'OPPID=' + OPPID,
                success: function (msg) {
                    $('#tblmHistoryBody').html(msg);
                }
            });
        }

        // Toggle dropdown visibility (optional, you can also just show the select always)
        function toggleSonoDropdown() {
            $("#sonoFilterSelect").toggle();
        }
    </script>
</head>

<body class="w3-small" style="background-color: rgb(241, 241, 241);">
    <!--main body -->

    <!-- header -->
    <div class="w3-row w3-blue-grey w3-top">
        <div class="w3-col s2 w3-blue-grey w3-center w3-border-right">
            <p>
                <span id="idpty" style="display: none;"> <?php echo $prdty; ?> </span>
                <span>
                    <?php if ($prdty == "FINISHING") {
                        echo "PAD SEWING";
                    } else {
                        echo $prdty;
                    } ?>
                </span>
            </p>
        </div>
        <div class="w3-col s6 w3-blue-grey w3-center">
            <p id="idLINENUM"><?php echo $lineNo; ?></p>
        </div>
        <div class="w3-col s2 w3-blue-grey w3-center">
            <input type="date" id="datePicker" class="w3-input w3-border" name="selectedDate" max="<?php echo date('Y-m-d'); ?>">
        </div>
    </div>

    <br><br>

    <!-- Container div for dataGrid -->
    <div class="w3-row" style="overflow-y:scroll;">
        <!-- dataGrid -->
        <table class="w3-table-all w3-striped w3-hoverable" id="lineInTbl">
            <thead>
                <tr class="w3-light-grey">
                    <th>No</th>
                    <th>
                        SONO
                        <i class="fas fa-caret-down" style="cursor: pointer; margin-left: 8px;" onclick="toggleSonoDropdown()"></i>
                        <select id="sonoFilterSelect" style="display: none; position: absolute; margin-top: 5px;" onchange="filterTableBySono()"></select>
                    </th>
                    <th>Buyer</th>
                    <th>Style</th>
                    <th>Color</th>
                    <th>NOP</th>
                    <th>WIP.Qty</th>
                    <th>Product Type</th>
                </tr>
            </thead>
            <tbody id="tLineIn">
            </tbody>
            <tfoot>
                <tr id="totalRow" style="font-weight: bold;">
                    <td colspan="6" style="text-align: right;">Total Qty:</td>
                    <td id="totalQty">0</td>
                </tr>
            </tfoot>
        </table>
        <!--End-dataGrid -->
    </div>

    <br><br><br>
    <!--End-Container div for dataGrid -->

    <!--footer -->
    <div class="w3-row w3-container w3-bottom w3-blue-grey">
        <a href="initialPage.php">
            <div class="w3-col s2 w3-blue-grey w3-center w3-border-right w3-hover-dark-grey " style="cursor: pointer ;">
                <p>
                    < BACK </p>
            </div>
        </a>
        <div onclick="onMSG()" class="w3-col s2 w3-blue-grey w3-center w3-border-right w3-hover-dark-grey"
            style="cursor: pointer ;">
            <p>MESSAGE</p>
        </div>
        <div onclick="onMYBOX()" class="w3-col s2  w3-center w3-hover-dark-grey w3-border-right"
            style="cursor: pointer ;">
            <p>MY-BOX</p>
        </div>
        <div class="w3-col s3 w3-blue-grey w3-center w3-border-right">
            <p>USERID:<span id="idUSERIDNEW"><?php echo $USERIDNEW; ?></span></p>
        </div>
        <div class="w3-col s3 w3-blue-grey w3-center ">
            <p id="BUDAT"> <?php echo $date; ?> </p>
        </div>
    </div>
    <!--End-footer -->

    <!--Modal myBOX-->
    <div id="id02" class="w3-modal">
        <div class="w3-modal-content">
            <header class="w3-container w3-blue-grey">
                <span onclick="document.getElementById('id02').style.display='none'"
                    class="w3-button w3-display-topright" style="margin-top: 5px;">&times;</span>
                <p>MY-BOX Details.</p>
            </header>
            <div class="w3-row">
                <!--START:DataGrid LineWise -->
                <table class="w3-table-all w3-striped w3-hoverable w3-small" id="tblmyBOX">
                    <thead>
                        <tr class="w3-light-grey">
                            <th>Line</th>
                            <th>SO</th>
                            <th>Buyer</th>
                            <th>Style</th>
                            <th>Color</th>
                            <th>Product Type</th>
                            <th>Size</th>
                            <th>Country</th>
                            <th>OK</th>
                            <th>Defect</th>
                            <th>Reject</th>
                            <th>TotalQty</th>
                        </tr>
                    </thead>
                    <tbody id="tblmyBOXBody">
                    </tbody>
                </table>
                <!--END:DataGrid LineWise -->
            </div>
            <footer class="w3-container w3-blue-grey">
                <p>-</p>
            </footer>
        </div>
    </div>
    <!--END-Modal myBOX-->

    <!--Modal message part-->
    <div id="id03" class="w3-modal">
        <div class="w3-modal-content">
            <header class="w3-container w3-blue-grey">
                <span onclick="document.getElementById('id03').style.display='none'"
                    class="w3-button w3-display-topright" style="margin-top: 5px;">&times;</span>
                <p>Message</p>
            </header>
            <div class="w3-row">
                <div class="w3-bar w3-black">
                    <button class="w3-bar-item w3-button" onclick="openCity('SEND')">SEND</button>
                    <button class="w3-bar-item w3-button" onclick="openCity('HISTORY')">HISTORY</button>
                </div>
                <div id="SEND" class="w3-container city">
                    <br>
                    <textarea id="idMsgBody" class="w3-input w3-border" style="resize:none" spellcheck="false"></textarea>
                    <br>
                    <button onclick="onSendMessage()" class="w3-button w3-teal w3-mobile" id="idBMESS">SEND MESSAGE</button>
                    <br><br>
                </div>
                <div id="HISTORY" class="w3-container city" style="display:none">
                    <input type="date" id="idate" name="hDate" style="display:none">
                    <button onclick="onMsgHistory()" class="w3-button w3-teal w3-mobile" id="idBHistory" style="display:none">Message History</button>
                    <br>
                    <table class="w3-table-all w3-striped w3-hoverable" id="tblmHistory">
                        <thead>
                            <tr class="w3-light-grey">
                                <th>No</th>
                                <th>Department</th>
                                <th>TID</th>
                                <th>Date</th>
                                <th>Message</th>
                                <th>Reply</th>
                                <th>Reply Date</th>
                            </tr>
                        </thead>
                        <tbody id="tblmHistoryBody">
                        </tbody>
                    </table>
                    <br>
                </div>
            </div>
            <footer class="w3-container w3-blue-grey">
                <p>-</p>
            </footer>
        </div>
    </div>
    <!--END-Modal message part-->

</body>

</html>