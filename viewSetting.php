<!DOCTYPE html>
<html>
<link rel="stylesheet" type="text/css" href="css/w3.css">
</link>
<link rel="stylesheet" type="text/css" href="css/mycss.css">
</link>

<head>
    <title> DetailsReport </title>
    <meta charset="UTF-8">
    <script src="jquery.min.js"></script>
    <script type="text/javascript">
        $(document).ready(function() {
            onLoadMessage();
            var opid = 33;
            $.ajax({
                type: 'POST',
                url: 'ajaxViewSetting.php',
                data: {
                    opid: opid
                },
                success: function(rdate) {
                    var myDate = rdate;
                    var chunks = myDate.split('-');
                    var formattedDate = chunks[2] + '-' + chunks[1] + '-' + chunks[0];
                    document.getElementById("line").value = formattedDate;
                }
            });
        });

        function onZDispaly() {
            var opid = 11;
            var idate = document.getElementById("line").value;
            $.ajax({
                type: 'POST',
                url: 'ajaxViewSetting.php',
                data: {
                    opid: opid,
                    idate: idate
                },
                success: function(html) {
                    $('#tKPIVIEW').html(html);
                }
            });
            var opid = 12;
            var idate = document.getElementById("line").value;
            $.ajax({
                type: 'POST',
                url: 'ajaxViewSetting.php',
                data: {
                    opid: opid,
                    idate: idate
                },
                success: function(html) {
                    $('#tDHU').html(html);
                }
            });
        };

        // SAP Ztarget
        function onSAPZTargetDisplay() {
            var opid = 16;
            $.ajax({
                type: 'POST',
                url: 'ajaxViewSetting.php',
                data: {
                    opid: opid
                },
                success: function(html) {
                    $('#tblSAPZTargetBody').html(html);
                }
            });
        }

        function onLoadDisplay() {
            var opid = 13;
            $.ajax({
                type: 'POST',
                url: 'ajaxViewSetting.php',
                data: {
                    opid: opid
                },
                success: function(html) {
                    $('#tblRunBody').html(html);
                }
            });
        };

        function onZTargetAdjust() {
            var pwd = prompt("Please enter your password", "*****");
            if (pwd == "apps") {
                var r = confirm("Ztarget Adjust will start now!");
                if (r == true) {
                    var opid = 14;
                    $.ajax({
                        type: 'POST',
                        url: 'ajaxViewSetting.php',
                        data: {
                            opid: opid
                        },
                        success: function(msg) {
                            alert(msg);
                        }
                    });
                }
            } else {
                alert("Wrong password")
            }
        };

        function onArchiveData() {
            var pwd = prompt("Please enter your password", "*****");
            if (pwd == "apps") {
                var r = confirm("Archive will start now!");
                if (r == true) {
                    $.ajax({
                        type: 'POST',
                        url: 'ajaxViewArchive.php',
                        data: {},
                        success: function(done) {
                            alert("Archive Completed");
                        }
                    });
                }
            } else {
                alert("Wrong password")
            }
        };

        function openCity(evt, cityName) {
            var i, x, tablinks;
            x = document.getElementsByClassName("city");
            for (i = 0; i < x.length; i++) {
                x[i].style.display = "none";
            }
            tablinks = document.getElementsByClassName("tablink");
            for (i = 0; i < x.length; i++) {
                tablinks[i].className = tablinks[i].className.replace(" w3-red", "");
            }
            document.getElementById(cityName).style.display = "block";
            evt.currentTarget.className += " w3-red";

            if (cityName === 'TABAF') {
                var $tbody = $('#tblAddClosedBody');
                var currentHtml = $tbody.html().trim();
                if (currentHtml === '' || currentHtml.indexOf('Click \"List Of All Closed Orders\"') !== -1) {
                    $tbody.html('<tr><td colspan="4" style="text-align:center;">Click "List Of All Closed Orders" button to load data.</td></tr>');
                }
            }
        }

        function onLoadMessage() {
            var opid = 15;
            $.ajax({
                type: 'POST',
                url: 'ajaxViewSetting.php',
                data: 'opid=' + opid,
                success: function(msg) {
                    $('#tblmHistoryBody').html(msg);
                }
            });
        }

        function onRemoveClosedOrder() {
            var person = prompt("Please enter your password");
            if (person != '786') {
                alert('Wrong password');
                return;
            }
            var items = [];
            $('.idsoclose_bulk').each(function() {
                var v = $(this).val().trim();
                if (v) items.push(v);
            });
            if (items.length === 0) {
                var txt = $('#idsoclose_bulk_paste').val() || '';
                var parts = txt.split(/\r?\n|,|;|\s+/);
                for (var i = 0; i < parts.length; i++) {
                    var v = parts[i].trim();
                    if (v) items.push(v);
                }
            }
            if (items.length === 0) {
                alert('Please provide at least one SO');
                return;
            }
            if (!confirm('Proceed to remove ' + items.length + ' sales orders ?')) return;
            $.ajax({
                type: 'POST',
                url: 'ajaxViewSetting.php',
                data: {
                    opid: 57,
                    socls: items.join(',')
                },
                success: function(msg) {
                    alert(msg);
                    try {
                        location.reload();
                    } catch (e) {}
                }
            });
        }

        var addClosedSearchTimer = null;

        function onAddClosedOrderDisplay(q) {
            var opid = 56;
            if (typeof q === 'undefined') q = '';
            $('#tblAddClosedBody').html('<tr><td colspan="4" style="text-align:center;">Loading All Closed Order Data...</td></tr>');
            $.ajax({
                type: 'POST',
                url: 'ajaxViewSetting.php',
                data: {
                    opid: opid,
                    q: q
                },
                success: function(html) {
                    $('#tblAddClosedBody').html(html);
                },
                error: function() {
                    $('#tblAddClosedBody').html('<tr><td colspan="4" style="text-align:center; color:red;">Error loading data. Please try again.</td></tr>');
                }
            });
        }

        function resetAndLoadClosedOrders() {
            $('#idsoclose_search').val('');
            onAddClosedOrderDisplay('');
        }

        $(document).ready(function() {
            $('#idsoclose_search').on('keyup', function(e) {
                var q = $(this).val().trim();
                if (addClosedSearchTimer) clearTimeout(addClosedSearchTimer);
                addClosedSearchTimer = setTimeout(function() {
                    onAddClosedOrderDisplay(q);
                }, 300);
            });
        });

        $(document).ready(function() {
            $(document).on('click', 'button', function() {
                try {
                    var txt = $(this).text().trim();
                    if (txt.length > 0) document.title = txt;
                } catch (e) {}
            });
        });

        $(document).ready(function() {
            function parseAndBuildInputs(text) {
                var arr = [];
                if (!text) text = '';
                var parts = text.split(/\r?\n|,|;|\s+/);
                for (var i = 0; i < parts.length; i++) {
                    var v = parts[i].trim();
                    if (v.length > 0) arr.push(v);
                }
                var container = $('#idsoclose_bulk_container');
                container.empty();
                for (var i = 0; i < arr.length; i++) {
                    var inp = $('<input>').attr('type', 'text').addClass('idsoclose_bulk').val(arr[i]).css({
                        padding: '6px',
                        marginBottom: '4px',
                        width: '100%'
                    });
                    container.append(inp);
                }
            }

            $('#idsoclose_bulk_paste').on('paste input', function(e) {
                var that = this;
                setTimeout(function() {
                    var text = $(that).val();
                    parseAndBuildInputs(text);
                }, 50);
            });
        });

        function onAddClosedOrderRemove() {
            var person = prompt("Please enter your password");
            if (person == '786') {
                var soclose = document.getElementById('idsoclose_add').value.trim();
                if (soclose === '') {
                    alert('Please enter SO No');
                    return;
                }
                var opid = 55;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxViewSetting.php',
                    data: {
                        opid: opid,
                        socl: soclose
                    },
                    success: function(msg) {
                        alert(msg);
                        try {
                            location.reload();
                        } catch (e) {
                            document.getElementById('idsoclose_add').value = '';
                            if ($('#TABAF').is(':visible')) {
                                onAddClosedOrderDisplay('');
                            }
                        }
                    }
                });
            } else {
                alert('Wrong password');
            }
        }
    </script>
</head>

<!-- MainBody -->

<body class="w3-small" onload="onLoadDisplay()">
    <div class="w3-row w3-blue-grey">
        <div class="w3-col s2  w3-center w3-border-right">
            <a href="initialPage.php">
                <p id="SONO"> BACK </p>
            </a>
        </div>
        <div class="w3-col s4  w3-center w3-border-right">
            <p id="BUYER"> RUNNING SO & ZTARGET CHECK</p>
        </div>
        <div class="w3-col s3  w3-center w3-border-right">
            <p id="STYLE">REPORT</p>
        </div>
        <div class="w3-col s3  w3-center">
            <p id="COLOR">DISPLAY</p>
        </div>
    </div>

    <div class="w3-container">
        <p>Report will be display on each tab</p>
        <div class="w3-bar w3-black">
            <button class="w3-bar-item w3-button tablink w3-red" onclick="openCity(event,'TABAA')">Running SO</button>
            <button class="w3-bar-item w3-button tablink " onclick="openCity(event,'TABAB')">ZTarget</button>
            <button class="w3-bar-item w3-button tablink " onclick="openCity(event,'TABAC')">All Message History</button>
            <button class="w3-bar-item w3-button tablink " onclick="openCity(event,'TABAD')">Add to Close Sales Order</button>
            <button class="w3-bar-item w3-button tablink " onclick="openCity(event,'TABAF')">Close Order List</button>
            <button class="w3-bar-item w3-button tablink w3-green" onclick="openCity(event,'TABAE')">SAP Ztarget</button>
        </div>

        <div id="TABAA" class="w3-container w3-border city">
            <div class="w3-row">
                <input id="myInputColor" type="text" placeholder="Search..">
            </div>
            <div class="w3-row" style="overflow-y:scroll;">
                <table class="w3-table-all  w3-striped w3-hoverable" id="tblRun">
                    <thead>
                        <tr class="w3-light-grey">
                            <th>NO</th>
                            <th>LineNo</th>
                            <th>Date</th>
                            <th>LineNo(Running)</th>
                            <th>SO(Running)</th>
                            <th>BUYER</th>
                            <th>STYLE</th>
                            <th>MP</th>
                            <th>SPHOUR</th>
                            <th>SMV</th>
                            <th>EFF</th>
                            <th>TARGET</th>
                            <th>OPERATOR</th>
                            <th>HELPER</th>
                            <th>UPTIME</th>
                            <th>DBUPTIME</th>
                        </tr>
                    </thead>
                    <tbody id="tblRunBody">
                    </tbody>
                </table>
            </div>
            <br>
        </div>

        <div id="TABAB" class="w3-container w3-border city" style="display:none">
            <div class="w3-row">
                <label for="line"> Line No: <?php echo $lineNo; ?></label>
                <input type="date" id="line" name="line">
                <button class="w3-button w3-teal" onclick="onZDispaly()">Display</button>
                <button class="w3-button w3-teal" onclick="onZTargetAdjust()">ZTarget Adjust</button>
                <button class="w3-button w3-teal" onclick="onArchiveData()">Archive Data</button>
            </div>
            <p>Ztarget:</p>
            <div class="w3-row" style="overflow-y:scroll;">
                <table class="w3-table-all  w3-striped w3-hoverable" id="tblTARGET">
                    <thead>
                        <tr class="w3-light-grey">
                            <th>NO</th>
                            <th>TID</th>
                            <th>DATE(dmy)</th>
                            <th>LINE NO</th>
                            <th>SO</th>
                            <th>BUYER</th>
                            <th>STYLE</th>
                            <th>MP</th>
                            <th>SPHOUR</th>
                            <th>SMV</th>
                            <th>EFF</th>
                            <th>TARGET</th>
                            <th>OPERATOR</th>
                            <th>HELPER</th>
                            <th>UPTIME</th>
                            <th>DBUPTIME</th>
                        </tr>
                    </thead>
                    <tbody id="tKPIVIEW">
                    </tbody>
                </table>
            </div>
            <br>
            <p>DHU:</p>
            <div class="w3-row" style="overflow-y:scroll;">
                <table class="w3-table-all  w3-striped w3-hoverable" id="tblDHU">
                    <thead>
                        <tr class="w3-light-grey">
                            <th>NO</th>
                            <th>TID</th>
                            <th>DATE(dmy)</th>
                            <th>LINE NO</th>
                            <th>DHU</th>
                            <th>UPTIME</th>
                            <th>DBUPTIME</th>
                        </tr>
                    </thead>
                    <tbody id="tDHU">
                    </tbody>
                </table>
            </div>
        </div>

        <div id="TABAC" class="w3-container w3-border city" style="display:none">
            <p> All Message History Showing. </p>
            <br>
            <table class="w3-table-all  w3-striped w3-hoverable" id="tblmHistory">
                <thead>
                    <tr class="w3-light-grey">
                        <th>No</th>
                        <th>TID</th>
                        <th>Department</th>
                        <th>LineNo/User</th>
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

        <div id="TABAD" class="w3-container w3-border city" style="display:none">
            <p style="font-weight: bold; font-size: larger; color: purple;">Remove Closed Order:</p>
            <div style="max-width:900px;">
                <p style="margin:4px 0;">Paste Multiple Sales Order Numbers Here: </p>
                <textarea id="idsoclose_bulk_paste" placeholder="Paste Sales Orders here..." style="width:100%;height:120px;padding:8px;"></textarea>
            </div>
            <br>
            <div class="w3-row">
                <div id="idsoclose_bulk_container" style="display:flex;flex-direction:column;gap:6px;max-width:400px;">
                </div>
            </div>
            <br>
            <button class="w3-button w3-teal" onclick="onRemoveClosedOrder()" style="margin: 5px;">Remove Closed Order</button>
        </div>

        <div id="TABAE" class="w3-container w3-border city" style="display:none">
            <div class="w3-row">
                <button class="w3-button w3-teal" onclick="onSAPZTargetDisplay()">SAP Ztarget Display</button>
            </div>
            <div class="w3-row" style="overflow-y:scroll;">
                <table class="w3-table-all w3-striped w3-hoverable" id="tblSAPZTarget">
                    <thead>
                        <tr class="w3-light-grey">
                            <th>NO</th>
                            <th>Date</th>
                            <th>LineNo</th>
                            <th>SI Num</th>
                            <th>SO</th>
                            <th>BUYER</th>
                            <th>STYLE</th>
                            <th>MP</th>
                            <th>SPHOUR</th>
                            <th>SMV</th>
                            <th>EFF</th>
                            <th>TARGET</th>
                            <th>OPERATOR</th>
                            <th>HELPER</th>
                            <th>UPTIME</th>
                            <th>DBUPTIME</th>
                        </tr>
                    </thead>
                    <tbody id="tblSAPZTargetBody">
                    </tbody>
                </table>
            </div>
            <br>
        </div>

        <div id="TABAF" class="w3-container w3-border city" style="display:none">
            <p style="font-weight: bold; font-size: larger; color: purple;">Closed Order List:</p>
            <div class="w3-row">
                <input type="text" name="soclose_add" id="idsoclose_add" placeholder="Enter SO No" style="margin-right:8px; padding:6px;">
                <button class="w3-button w3-red" onclick="onAddClosedOrderRemove()">Add to Open Sales Order</button>
                <button class="w3-button w3-teal" onclick="resetAndLoadClosedOrders()" style="margin-left:8px;">List Of All Closed Orders</button>
                <div style="float:right;">
                    <input type="text" id="idsoclose_search" placeholder="Search Sales Order" style="padding:8px; width:220px;">
                </div>
            </div>
            <br>
            <div class="w3-row" style="overflow-y:auto; ">
                <table class="w3-table-all w3-striped w3-hoverable" id="tblAddClosed" style="width:100%;">
                    <thead>
                        <tr class="w3-light-grey">
                            <th>No</th>
                            <th>Date</th>
                            <th>Plant</th>
                            <th>Sales Order</th>
                        </tr>
                    </thead>
                    <tbody id="tblAddClosedBody">
                        <tr>
                            <td colspan="4" style="text-align:center;">Click "List Of All Closed Orders" button to load data.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>