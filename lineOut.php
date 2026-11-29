<?PHP session_start();
$vPTYP = $_SESSION['PRDTY'];
$vSONO = $_SESSION['sono'];
$vBUYER = $_SESSION['BUYER'];
$vSTYLE = $_SESSION['STYLE'];
$vCOLOR = $_SESSION['COLOR'];
$vPROTYPE = $_SESSION['P_PRO_TYPE'];  // <-- Added
$vFIT = $_SESSION['FITTY'];
$vCNTY = $_SESSION['CNTRY'];
$vLINE = $_SESSION['LNNEW'];
$vUID = $_SESSION['IDNEW'];
$vDATE = $_SESSION['DATE'];
// Load allowed users from DB table `date_show_user`
include_once 'config.php';
$allowedUsersFromDb = array();
$resAllowed = $db->query("SELECT user_id FROM date_show_user ORDER BY id ASC");
if ($resAllowed) {
    while ($rowA = $resAllowed->fetch_assoc()) {
        $allowedUsersFromDb[] = $rowA['user_id'];
    }
}
?>
<!DOCTYPE html>
<html>

<head>
    <!-- <link rel="stylesheet" type="text/css" href="css/message.css">
    </link> -->
    <link rel="stylesheet" href="css/message.css">
    <link rel="stylesheet" type="text/css" href="css/w3.css">
    </link>
    <link rel="stylesheet" type="text/css" href="css/font-awesome.min.css">
    </link>
    <script src="jquery.min.js"></script>

    <script language="javascript" type="text/javascript">
        $(function() {
            onLoadUrlVar();
            onLoadSessionVar();
            onSizeLoad();
            onRejectOperationLoad();
            onLoadRejectOld();
            onBGColorChange();
        });



        function selectTimeSlot(button) {
            if (button.value == "13") {
                return;
            }

            var buttons = document.querySelectorAll('.time-slot-btn');
            buttons.forEach(function(btn) {
                btn.classList.remove('selected');
                // Only clear background color for enabled buttons
                if (!btn.disabled) {
                    btn.style.backgroundColor = '';
                    btn.style.color = 'black';
                }
            });

            button.classList.add('selected');
            button.style.backgroundColor = 'green';
            button.style.color = 'white';            
            document.getElementById('idTimeSlot').innerText = button.value;

            var dateElement = document.getElementById('BUDAT');
            var originalDate = dateElement.getAttribute('data-original') || dateElement.innerText.trim();
            dateElement.innerText = originalDate;

            var dhakaNow = getDhakaNowParts();
            if (parseInt(button.value, 10) === 23 && dhakaNow.hour < 7) {
                // Always show "current date - 1 day" for the 23-24 slot after
                // midnight. Do not subtract from the displayed/session date,
                // otherwise it moves back one more day each time.
                var previousDate = new Date(Date.UTC(
                    dhakaNow.year,
                    dhakaNow.month - 1,
                    dhakaNow.day - 1
                ));
                dateElement.innerText =
                    String(previousDate.getUTCDate()).padStart(2, '0') + '-' +
                    String(previousDate.getUTCMonth() + 1).padStart(2, '0') + '-' +
                    previousDate.getUTCFullYear();
            }
        }

        function getDhakaNowParts() {
            var parts = new Intl.DateTimeFormat('en-GB', {
                timeZone: 'Asia/Dhaka',
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                hourCycle: 'h23'
            }).formatToParts(new Date());
            var values = {};
            parts.forEach(function(part) {
                if (part.type !== 'literal') {
                    values[part.type] = parseInt(part.value, 10);
                }
            });
            return values;
        }

        function setupTimeSlots() {
            const buttons = document.querySelectorAll('.time-slot-btn');
            const dhakaNow = getDhakaNowParts();
            const currentHour = dhakaNow.hour;
            const currentMinutes = dhakaNow.minute;
            const processType = (document.getElementById('idpty').innerText || '').trim().toUpperCase();
            const previousSlotCutoffMinutes = processType === 'SEWING'
                ? 10
                : (processType === 'FINISHING' || processType === 'PACKING' ? 30 : 40);

            const budatElement = document.getElementById('BUDAT');
            const displayedDateStr = budatElement.textContent.trim();

            const todayDay = String(dhakaNow.day).padStart(2, '0');
            const todayMonth = String(dhakaNow.month).padStart(2, '0');
            const todayYear = dhakaNow.year;
            const todayFormatted = `${todayDay}-${todayMonth}-${todayYear}`;

            const isToday = displayedDateStr === todayFormatted;

            let uid = '';
            const uidEl = document.getElementById('UID');
            if (uidEl) uid = uidEl.textContent.trim();
            const allowedUsers = <?php echo json_encode($allowedUsersFromDb); ?>;
            const normUid = (uid || '').toString().trim().toLowerCase();
            const allowedLower = allowedUsers.map(u => (u || '').toString().trim().toLowerCase());
            const isAllowedUser = allowedLower.includes(normUid);

            const isLateNight = (currentHour >= 0 && currentHour < 7); // 00:00 to 06:59

            buttons.forEach(button => {
                const hourValue = parseInt(button.value);
                if (hourValue === 13) {
                    button.disabled = true;
                    button.style.backgroundColor = 'red';
                    button.style.cursor = 'not-allowed';
                    return;
                }

                if (isAllowedUser) {
                    button.disabled = false;
                    try {
                        button.removeAttribute('disabled');
                    } catch (e) {}
                    button.style.backgroundColor = '';
                    button.style.cursor = 'pointer';

                    // Add special styling for 23-24 slot during midnight
                    if (hourValue === 23 && isLateNight) {
                        button.style.backgroundColor = 'yellow'; // Yellow color to indicate next-day production
                        button.title = "23-24 (Will be recorded as previous day's production)";
                    }
                    return;
                }

                if (hourValue === 13) {
                    button.disabled = true;
                    button.style.backgroundColor = 'red';
                    return;
                }

                if (!isToday) {
                    button.disabled = false;
                    button.style.backgroundColor = '';
                    return;
                }

                // Special handling for 23-24 slot during late night
                if (hourValue === 23 && isLateNight && isToday) {
                    button.disabled = false;
                    button.style.backgroundColor = 'yellow'; // Yellow color
                    button.title = "23-24 (Will be recorded as previous day's production)";
                    return;
                }

                if (currentHour === 14 && currentMinutes < previousSlotCutoffMinutes && hourValue === 12) {
                    button.disabled = false;
                    button.style.backgroundColor = '';
                    return;
                }

                if (hourValue === currentHour) {
                    button.disabled = currentMinutes < 15;
                    button.style.backgroundColor = button.disabled ? 'red' : '';
                    return;
                }

                if (hourValue === currentHour - 1) {
                    button.disabled = currentMinutes >= previousSlotCutoffMinutes;
                    button.style.backgroundColor = button.disabled ? 'red' : '';
                    return;
                }

                if (hourValue < currentHour) {
                    button.disabled = true;
                    button.style.backgroundColor = 'red';
                    return;
                }

                button.disabled = true;
                button.style.backgroundColor = 'red';
            });
        }
        // Run on page load and every 1 minute
        window.onload = setupTimeSlots;
        setInterval(setupTimeSlots, 60000);

        function onLoadSessionVar() {
            var opid = 1;
            $.ajax({
                type: 'POST',
                url: 'ajaxlineOut.php',
                data: {
                    OPPID: opid
                },
                dataType: "json",
                success: function(data) {
                    // Use the live session PRDTY. PTNEW is a stale copy captured
                    // earlier in lineOutType.php and can still hold the previously
                    // selected process type, which would save sewing output as PAD.
                    document.getElementById('idpty').innerText = data['PRDTY'] || data['PTNEW'] || '';
                    document.getElementById('SONO').innerText = data['sono'];
                    document.getElementById('BUYER').innerText = data['BUYER'];
                    document.getElementById('STYLE').innerText = data['STYLE'];
                    document.getElementById('COLOR').innerText = data['COLOR'];
                    document.getElementById('PROTYPE').innerText = data['P_PRO_TYPE'];
                    document.getElementById('FITTY').innerText = data['FITTY'];
                    document.getElementById('idLINE').innerText = data['LNNEW'];
                    document.getElementById('UID').innerText = data['IDNEW'];

                    // DATE handling: if in midnight and 23-24 slot, adjust date for display
                    var originalDate = data['DATE'];
                    // For UI display, we show the actual production date (will be adjusted on server)
                    // But for reference, if we're in late night, we might want to show that 23-24 means previous day
                    document.getElementById('BUDAT').innerText = originalDate;
                    document.getElementById('BUDAT').setAttribute('data-original', originalDate);

                    document.getElementById('CC').innerText = data['CNTRY'];
                    setupTimeSlots();
                }
            })
        }

        function onSizeLoad() {
            var PRDTY = document.getElementById("idpty").innerText;
            var OPPID = 31;
            $.ajax({
                type: 'POST',
                url: 'ajaxLineOut.php',
                data: {
                    OPPID: OPPID,
                    PRDTY: PRDTY
                },
                success: function(html) {
                    $('#idSizeDiv').html(html);
                }
            });

        }
        // Declare global variables for rejectName and selectedValue
        var rejectName = '';
        var selectedValue = '';

        function onSave() {
            var FITTY = document.getElementById("FITTY").innerText;
            if (FITTY == 'REJECT') {
                document.getElementById("btnSave1").disabled = true;
            }

            // Retrieve the selected time slot value
            var selectedTimeSlot = document.getElementById('idTimeSlot').innerText;
            var currentQty = parseInt(document.getElementById("qty").innerText, 10);

            var dateElement = document.getElementById("BUDAT");
            var BUDAT = dateElement.getAttribute('data-original') || dateElement.innerText.trim();

            // Validation: QTY must be at least 1
            if (isNaN(currentQty) || currentQty < 1) {
                ToastMessage("Wrong: QTY must be at least 1", "error");
                document.getElementById("btnSave1").disabled = false;
                return;
            }

            // Build defect object array
            var objdef = [];
            if (($("button.defitem").length) >= 1) {
                $('.defitem').each(function(i, obj) {
                    var dItem = obj.innerHTML;
                    var localVar = String(dItem.trim());
                    localVar = localVar.replace(/<\/?span[^>]*>/g, "");
                    localVar = localVar.substr(0, localVar.indexOf(')') + 1);
                    var defQty = parseInt(document.getElementById(localVar).innerText);
                    var defName = localVar;
                    var defId = localVar.match(/\d+/);
                    tmp = {
                        'id': defId,
                        'name': defName.trim(),
                        'dqty': defQty
                    };
                    objdef.push(tmp);
                });
            } else {
                objdef = [''];
            }

            // Get all form values
            var OPPID = 11;
            var SONO = document.getElementById("SONO").innerText;
            var BUYER = document.getElementById("BUYER").innerText;
            var STYLE = document.getElementById("STYLE").innerText;
            var COLOR = document.getElementById("COLOR").innerText;
            var SIZE = document.getElementById("size").innerText;
            var QTY = document.getElementById("qty").innerText;

            // Validate REJECT size
            if (FITTY == 'REJECT' && SIZE == 'SIZE') {
                ToastMessage("Wrong: Invalid SIZE for REJECT", "error");
                document.getElementById("btnSave1").disabled = false;
                return;
            }

            var UID = document.getElementById("UID").innerText;
            var OPID = document.getElementById("OPID").innerText;
            var LINE = document.getElementById("idLINE").innerText;
            var idUID = document.getElementById("UID").innerText;
            var PRDTY = document.getElementById("idpty").innerText;

            // Never post a production row without a line number.
            // Without this the server used to accept a blank LINENO and store
            // the row with an empty line.
            var lineCheck = (LINE || '').trim();
            if (lineCheck === '' || lineCheck === '-' || lineCheck.toLowerCase() === 'undefined') {
                ToastMessage("Line number missing. Please login again and select the line.", "error");
                document.getElementById("btnSave1").disabled = false;
                var btnSaveA = document.getElementById("btnSave");
                if (btnSaveA) btnSaveA.disabled = false;
                return;
            }
            var varCC = document.getElementById('CC').innerText;

            if (varCC != '-') {
                varCC = varCC.substring(0, 2);
            }

            // ========== START: Client-side WIP Checks ==========
            // 1) Grand WIP check
            var grandEl = document.getElementById('grandWipBox');
            if (grandEl) {
                var g = (grandEl.innerText || '').match(/(-?\d+)$/);
                if (g) {
                    var grandRemaining = parseInt(g[1], 10);
                    if (currentQty > grandRemaining) {
                        alert('Overproduction: Grand Remaining: ' + grandRemaining);
                        return;
                    }
                }
            }

            // 2) Per-size check
            if (SIZE && SIZE !== 'SIZE') {
                var btnsCheck = document.querySelectorAll('.size-buttons button');
                var currentRemaining = null;
                btnsCheck.forEach(function(bc) {
                    var sizeDiv = bc.querySelector('div');
                    if (!sizeDiv) return;
                    if (sizeDiv.innerText.trim() === SIZE) {
                        var wipDivs = bc.querySelectorAll('div');
                        if (wipDivs && wipDivs.length >= 2) {
                            var wipText = wipDivs[1].innerText || '';
                            var m = wipText.match(/(-?\d+)/);
                            if (m) currentRemaining = parseInt(m[1], 10);
                        }
                    }
                });
                if (currentRemaining !== null && currentRemaining < currentQty) {
                    alert('Overproduction for size ' + SIZE + '. Remaining WIP: ' + currentRemaining);
                    return;
                }
            }
            // ========== END: Client-side WIP Checks ==========

            // AJAX call to save data
            $.ajax({
                type: 'POST',
                url: 'ajaxLineOut.php',
                data: {
                    OPPID: OPPID,
                    BUDAT: BUDAT,
                    SONO: SONO,
                    BUYER: BUYER,
                    STYLE: STYLE,
                    COLOR: COLOR,
                    SIZE: SIZE,
                    QTY: QTY,
                    UID: UID,
                    TYPE: FITTY,
                    OPID: OPID,
                    REJID: objdef,
                    LINE: LINE,
                    PRDTY: PRDTY,
                    PROTYPE: document.getElementById("PROTYPE").innerText,
                    CC: varCC,
                    rejectName: rejectName,
                    selectedValue: selectedValue,
                    TIME_SLOT: selectedTimeSlot,
                },
                success: function(msg) {
                    var text = (typeof msg === 'string') ? msg : JSON.stringify(msg);

                    if (text.indexOf('Overproduction') !== -1 ||
                        text.indexOf('Over Production') !== -1 ||
                        text.indexOf('Overproduction blocked') !== -1) {
                        alert(text);
                        return;
                    } else {
                        ToastMessage(text, "success");
                    }

                    // Update UI for the selected size (decrement displayed WIP)
                    try {
                        var selSize = SIZE;
                        var usedQty = parseInt(QTY, 10) || 0;

                        if (selSize && selSize !== 'SIZE' && usedQty > 0) {
                            var btns = document.querySelectorAll('.size-buttons button');
                            btns.forEach(function(b) {
                                var sizeDiv = b.querySelector('div');
                                if (!sizeDiv) return;
                                var sizeText = sizeDiv.innerText.trim();
                                if (sizeText === selSize) {
                                    var wipDivs = b.querySelectorAll('div');
                                    if (wipDivs && wipDivs.length >= 2) {
                                        var wipDiv = wipDivs[1];
                                        var wipText = wipDiv.innerText || '';
                                        var m = wipText.match(/(-?\d+)/);
                                        if (m) {
                                            var current = parseInt(m[1], 10);
                                            var updated = current - usedQty;
                                            wipDiv.innerText = '' + updated;

                                            if (updated < 0) {
                                                wipDiv.style.background = 'red';
                                                try {
                                                    b.style.border = '3px solid red';
                                                } catch (e) {}
                                            } else {
                                                if (updated === 0) {
                                                    wipDiv.style.background = '#dc3545';
                                                } else {
                                                    wipDiv.style.background = '#28a745';
                                                }
                                                try {
                                                    b.style.border = '';
                                                } catch (e) {}
                                            }
                                        }
                                    }
                                }
                            });

                            // Update Grand WIP
                            try {
                                var grandEl = document.getElementById('grandWipBox');
                                if (grandEl) {
                                    var gm = (grandEl.innerText || '').match(/(-?\d+)$/);
                                    if (gm) {
                                        var grandCur = parseInt(gm[1], 10);
                                        var grandUpdated = grandCur - usedQty;
                                        var prefix = (grandEl.innerText || '').replace(/(-?\d+)$/, '').trim();
                                        if (prefix === '') prefix = 'Grand WIP:';
                                        grandEl.innerHTML = '<strong>' + prefix + ' ' + grandUpdated + '</strong>';
                                    }
                                }
                            } catch (e) {}
                        }

                        setTimeout(function() {
                            document.getElementById('idTimeSlot').innerText = '';
                            document.querySelectorAll('.time-slot-btn').forEach(btn => btn.classList.remove('selected'));
                            var dateElement = document.getElementById('BUDAT');
                            dateElement.innerText = dateElement.getAttribute('data-original') || dateElement.innerText.trim();
                            setupTimeSlots();

                            if (FITTY == 'DEFECT' || FITTY == 'REJECT') {
                                $(location).attr('href', 'lineOutType.php');
                            }
                        }, 1000);
                    } catch (e) {
                        console.error('Error updating size WIP in UI:', e);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    ToastMessage('Error saving data: ' + error, 'error');
                }
            });

            // Reset UI elements
            document.getElementById("OPID").innerText = '';
            $("button.defitem").remove();
            document.getElementById("qty").innerText = 1;
            document.getElementById("size").innerText = 'SIZE';
            document.getElementById('idSizeDiv').style.display = 'block';
            document.getElementById('rejOpDev').style.display = 'none';
            document.getElementById('rejListDev').style.display = 'none';
        }

        function ToastMessage(msg, type = "error") {
            var x = document.getElementById("snackbar");
            x.innerHTML = msg;

            // Reset styles first
            x.style.backgroundColor = "";
            x.style.color = "";
            x.style.fontWeight = "bold";

            // Apply type-based styling
            if (type === "success") {
                x.style.backgroundColor = "#d4edda";
                x.style.color = "#155724";
            } else if (type === "error") {
                x.style.backgroundColor = "#f44336";
                x.style.color = "#ffffff";
            }

            x.className = "show";
            setTimeout(function() {
                x.className = x.className.replace("show", "");
            }, 2000);
        }



        function onRejectOperationLoad() {
            var PRDTY = document.getElementById("idpty").innerText;
            var OPPID = 32;
            $.ajax({
                type: 'POST',
                url: 'ajaxLineOut.php',
                data: {
                    OPPID: OPPID,
                    PRDTY: PRDTY
                },
                success: function(html) {
                    $('#rejOpDiv').html(html);
                }
            });
        }

        function onRjectList(param) {
            var opid = param;
            var PRDTY = document.getElementById("idpty").innerText;
            $.ajax({
                type: 'POST',
                url: 'ajaxRejectList.php',
                data: {
                    opid: opid,
                    PRDTY: PRDTY
                },
                success: function(html) {
                    $('#opid1').html(html);
                }
            });
            document.getElementById("OPID").innerText = opid;
            //document.getElementById("REJID").innerText ='';
        }

        function onRejectClick(param) {
            // new code for multiple defect enable
            var defclicked = param.trim();
            var lendef = $("button.defitem").length;
            var iddef = lendef;
            var lv2 = "";
            var divdef = "<button name= '" + defclicked + "' onclick='onAddDefQty(this.name)' style='float:left;margin-right:10px;margin-top:5px;'class='w3-yellow w3-border w3-hover-red defitem'> " + defclicked + " <span id= '" + defclicked + "' class='w3-badge w3-margin-left w3-green defspanitem'>1</span></button>";
            if (lendef >= 1) {
                var oldval = '';
                var lvdefflag = 0;
                $('.defitem').each(function(i, obj) {
                    oldval = obj.innerHTML;
                    var lv1 = String(oldval.trim());
                    lv1 = lv1.replace(/<\/?span[^>]*>/g, "");
                    lv2 = String(defclicked.trim());
                    var lv2len = lv2.length;
                    lv1 = lv1.substr(0, lv2len);
                    if (lv1 === lv2) {
                        lvdefflag = 1;
                    }
                });
                if (lvdefflag == 0) {
                    $(".defcontain").append(divdef);
                } else {
                    var lv3 = parseInt(document.getElementById(lv2).innerText);
                    lv3 = lv3 + 1;
                    document.getElementById(lv2).innerHTML = lv3;
                }
            } else if (lendef == 0) {
                $(".defcontain").append(divdef);
            }
        }

        function onAddDefQty(param) {
            var val = parseInt(document.getElementById(param).innerText);
            if (val > 1) {
                document.getElementById(param).innerText = val - 1;
            } else {
                var btnName = document.getElementsByName(param);
                $(btnName).remove();
            }
        }

        function onSizeClick(param, wip, btnId) {
            // If wip is provided and <= 0, show popup and do not select size
            if (typeof wip !== 'undefined' && parseInt(wip, 10) <= 0) {
                ToastMessage('Size Qty Not Available', 'error');
                return;
            }

            // Clear previous selection visuals
            var btns = document.querySelectorAll('.size-buttons button');
            btns.forEach(function(b) {
                try {
                    b.style.border = '';
                } catch (e) {}
            });

            // Mark clicked button as selected (by id)
            if (typeof btnId !== 'undefined' && btnId) {
                var btn = document.getElementById(btnId);
                if (btn) {
                    try {
                        btn.style.border = '3px solid #0056b3';
                    } catch (e) {}
                }
            }

            document.getElementById("size").innerText = param;
            document.getElementById("size").style.fontWeight = "900";
        }

        function onAddQty(param) {
            var el = document.getElementById("qty");
            var val = parseInt(el.innerText.trim(), 10);
            if (isNaN(val) || val < 1) val = 1;

            if (param === "+1") {
                val = val + 1;
            } else if (param === "-1") {
                val = val - 1;
            } else if (param === "+5") {
                val = val + 5;
            } else if (param === "-5") {
                val = val - 5;
            }

            // enforce minimum of 1 (no negative or zero values)
            if (val < 1) val = 1;

            el.innerText = val;
        }


        function onModalReject() {
            var selectedTimeSlot = document.getElementById('idTimeSlot').innerText;

            if (selectedTimeSlot === '-' || !selectedTimeSlot) {
                ToastMessage("Please select a time slot first.", "error");
                return;
            }

            // ========== CONTINUE WITH EXISTING LOGIC ==========
            var vPROCESS = document.getElementById("idpty").innerText;
            var vSONO = document.getElementById("SONO").innerText;
            var vBUYER = document.getElementById("BUYER").innerText;
            var vSTYLE = document.getElementById("STYLE").innerText;
            var vCOLOR = document.getElementById("COLOR").innerText;
            var vUID = document.getElementById("UID").innerText;
            var vLINE = document.getElementById("idLINE").innerText;

            if (vPROCESS == '' || vSONO == '' || vBUYER == '' || vSTYLE == '' || vCOLOR == '' || vUID == '' || vLINE == '') {
                setTimeout(function() {
                    onPreviousPage(2);
                }, 2000);
                ToastMessage("Timeout. Login again", "error");
                return;
            }

            var FITTY = document.getElementById("FITTY").innerText;
            var val = document.getElementById("size").innerText;

            if (FITTY == 'DEFECT') {
                if (val != 'SIZE') {
                    document.getElementById('idSizeDiv').style.display = 'none';
                    document.getElementById('rejOpDev').style.display = 'block';
                    document.getElementById('rejListDev').style.display = 'block';
                    var rejid = $("button.defitem").length;
                    if (rejid >= 1) {
                        onSave();
                    }
                } else {
                    ToastMessage("Please select:'SIZE'", "error");
                }
            } else if (FITTY == 'REJECT') {
                if (val != 'SIZE') {
                    document.getElementById('idSizeDiv').style.display = 'none';
                    document.getElementById('btnSave').style.display = 'none';
                    document.getElementById('btnSave1').style.display = 'block';

                    $.ajax({
                        url: 'ajaxLineOut2.php',
                        type: 'GET',
                        dataType: 'json',
                        success: function(data) {
                            var rejmain = document.getElementById('rejmain');
                            rejmain.innerHTML = '';
                            var rejectNamesText = data.map(function(value) {
                                return `<div class="reject-item">${value}</div><br><br>`;
                            }).join('');
                            rejmain.innerHTML = rejectNamesText;
                            document.getElementById('rejmain').style.display = 'block';

                            $('.reject-item').on('click', function() {
                                var clickedRejectName = $(this).text();
                                showSubRejects(clickedRejectName);

                                // Bind only once: addEventListener() here used to pile up
                                // a new listener on every reject-name click, so one press of
                                // btnSave1 fired onSave() once per reject name touched.
                                $('#btnSave1').off('click.rejectSave').on('click.rejectSave', function() {
                                    if (selectedValue && selectedValue.length > 0) {
                                        document.getElementById('rejsub').style.display = 'none';
                                        document.getElementById('rejmain').style.display = 'none';
                                        onSave();
                                    } else {
                                        ToastMessage("Please select a sub reject.", "error");
                                    }
                                });
                            });
                        },
                        error: function(xhr, status, error) {
                            console.error('AJAX error:', status, error);
                        }
                    });
                } else {
                    ToastMessage("Please select: 'SIZE'", "error");
                }
            } else {
                if (val != 'SIZE') {
                    onSave();
                } else {
                    ToastMessage("Please select:'SIZE'", "error");
                }
            }
        }

        function showSubRejects(name) {
            // Assign rejectName to the global variable
            rejectName = name;
            $.ajax({
                url: 'ajaxLineOut2.php',
                type: 'GET',
                data: {
                    rejectname: rejectName
                },
                dataType: 'json',
                success: function(data) {
                    var rejsub = document.getElementById('rejsub');
                    rejsub.innerHTML = ''; // Clear existing content

                    // Create a new div for each sub-reject item
                    data.forEach(function(value) {
                        var itemDiv = document.createElement('div');
                        itemDiv.textContent = value; // Set the text for the item

                        // Apply inline styles to each item
                        itemDiv.style.padding = '10px';
                        itemDiv.style.fontSize = '16px';
                        itemDiv.style.backgroundColor = 'yellow';
                        itemDiv.style.color = 'black';
                        itemDiv.style.border = '1px solid #e9ecef';
                        itemDiv.style.borderRadius = '4px';
                        itemDiv.style.marginBottom = '10px';
                        itemDiv.style.textAlign = 'center';
                        itemDiv.style.cursor = 'pointer';
                        itemDiv.style.transition = 'background-color 0.3s';

                        // Add hover effect using JavaScript
                        itemDiv.onmouseover = function() {
                            itemDiv.style.backgroundColor = '#e9ecef';
                            itemDiv.style.color = 'black';
                            itemDiv.style.border = '1px solid #dee2e6';
                        };
                        itemDiv.onmouseout = function() {
                            itemDiv.style.backgroundColor = 'yellow';
                            itemDiv.style.color = 'black';
                            itemDiv.style.border = '1px solid #e9ecef';
                        };

                        itemDiv.onclick = function() {
                            // Store the clicked value in the selectedValue variable
                            selectedValue = value;
                            // Update the content of the defcontain div to display the selected value
                            var defContainDiv = document.querySelector('.defcontain');
                            defContainDiv.innerHTML = ''; // Clear previous content
                            var newContent = document.createElement('p'); // Create a new paragraph element for the selected value

                            // Create a span element to hold the text
                            var textSpan = document.createElement('span');
                            textSpan.textContent = selectedValue; // Set the text content to the selected value

                            // Apply styles to the span element
                            textSpan.style.backgroundColor = 'red'; // Set background color to red
                            textSpan.style.color = 'white'; // Set text color to white
                            textSpan.style.padding = '5px'; // Add some padding to the text
                            textSpan.style.borderRadius = '4px'; // Add border radius for rounded corners

                            // Append the span to the paragraph
                            newContent.appendChild(textSpan);

                            // Append the new paragraph to the defContainDiv
                            defContainDiv.appendChild(newContent);
                        };

                        // Append the item to the rejsub element
                        rejsub.appendChild(itemDiv);
                    });

                    rejsub.style.display = 'block'; // Show the rejsub element
                },
                error: function(xhr, status, error) {
                    console.error('AJAX error:', status, error);
                }
            });
        }

        function onDefectCat(param) {
            var PRDTY = document.getElementById("idpty").innerText;
            var OPPID = 33;
            var CATID = param;
            $.ajax({
                type: 'POST',
                url: 'ajaxLineOut.php',
                data: {
                    OPPID: OPPID,
                    CATID: CATID,
                    PRDTY: PRDTY
                },
                success: function(html) {
                    $('#rejOpDiv').html(html);
                }
            });
        }

        function onBGColorChange() {
            var FITTY = document.getElementById("FITTY").innerText;
            var div = document.getElementById('idSapce');
            var btn = document.getElementById('btnSave');
            var btnA = document.getElementById('btnAddFiveA');
            var btnB = document.getElementById('btnAddFiveB');
            var btnC = document.getElementById('btnAddOneA');
            var btnD = document.getElementById('btnAddOneB');
            if (FITTY == 'FIT') {
                div.className = 'w3-green';
                btn.className = "w3-button w3-green";
            } else if (FITTY == 'DEFECT') {
                div.className = 'w3-yellow';
                btn.className = "w3-button w3-yellow";
            } else if (FITTY == 'REJECT') {
                div.className = 'w3-red';
                btn.className = "w3-button w3-red";
                btnA.className = "w3-disabled";
                btnA.onclick = null;
                btnB.className = "w3-disabled";
                btnB.onclick = null;
                btnC.className = "w3-disabled";
                btnC.onclick = null;
                btnD.className = "w3-disabled";
                btnD.onclick = null;
            }
        }

        function onPreviousPage(param) {
            if (param == 1) {
                window.location.href = 'lineOutType.php';
            } else if (param == 2) {
                window.location.href = 'login.php';
            }
        }

        function onLoadUrlVar() {

        }


        function onMYBOX() {

            var VTYP = (document.getElementById('idpty').innerText).trim();
            var VSNO = document.getElementById('SONO').innerText;
            var VUID = document.getElementById('UID').innerText;
            var VBUDAT = document.getElementById("BUDAT").innerText;
            var VCOLOR = document.getElementById("COLOR").innerText;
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
                url: 'ajaxLineOut.php',
                data: {
                    OPPID: opid,
                    VSNO: VSNO,
                    VBUDAT: VBUDAT,
                    VCOLOR: VCOLOR
                },
                success: function(html) {
                    $('#tblmyBOXBody').html(html);
                }
            });
            document.getElementById('id02').style.display = 'block';
        }

        function onLoadRejectOld() {
            var opid = 2;
            $.ajax({
                type: 'POST',
                url: 'ajaxLineOut.php',
                data: {
                    OPPID: opid
                },
                success: function(html) {
                    $('#Table1Body').html(html);
                }
            });
        }
    </script>
</head>

<body>
    <!-- mainBodyHeaderDiv -->
    <div class="w3-row w3-blue-grey"
        style="display: flex; align-items: stretch; text-align: center;">

        <!-- PRDTY / PAD SEWING -->
        <div style="flex: 1; border-right: 1px solid white; 
                display: flex; padding: 20px; 
                align-items: center; justify-content: center;">

            <span id="idpty" style="display: none;"><?php echo $vPTYP; ?></span>

            <span>
                <?php
                if (trim($vPTYP) == "FINISHING") {
                    echo "PAD SEWING";
                } else {
                    echo $vPTYP;
                }
                ?>
            </span>
        </div>

        <!-- SONO -->
        <div style="flex: 1; border-right: 1px solid white; 
                display: flex; align-items: center; justify-content: center;">
            <p id="SONO" style="margin:0;"><?php echo $vSONO; ?></p>
        </div>

        <!-- BUYER -->
        <div style="flex: 1; border-right: 1px solid white; 
                display: flex; align-items: center; justify-content: center;">
            <p id="BUYER" style="margin:0;"><?php echo $vBUYER; ?></p>
        </div>

        <!-- STYLE -->
        <div style="flex: 1; border-right: 1px solid white; 
                display: flex; align-items: center; justify-content: center;">
            <p id="STYLE" style="margin:0;"><?php echo $vSTYLE; ?></p>
        </div>

        <!-- COLOR -->
        <div style="flex: 1; border-right: 1px solid white; 
                display: flex; align-items: center; justify-content: center;">
            <p id="COLOR" style="margin:0;"><?php echo $vCOLOR; ?></p>
        </div>

        <!-- P_PRO_TYPE -->
        <div style="flex: 1; display: flex; align-items: center; justify-content: center;">
            <p id="PROTYPE" style="margin:0;"><?php echo $vPROTYPE; ?></p>
        </div>

    </div>

    <!-- END-mainBodyHeaderDiv -->

    <div id="grandWipTopContainer" style="width:100%; display:block; padding:0 10px; box-sizing:border-box;">
        <div id="grandWipTop"></div>
    </div>
    <div style="height:10px" id="idSapce"></div> <!-- spacer -->

    <!-- bodyPart1Div -->
    <div class="w3-row w3-blue-grey" id="idDivBodyA">
        <div class="w3-col s2  w3-center w3-border-right w3-left-align w3-row-padding">
            <p id="CC"><?PHP echo $vCNTY ?></p>
        </div>
        <div class="w3-col s1  w3-center w3-border-right w3-left-align w3-row-padding">
            <p id="FITTY"><?PHP echo $vFIT ?></p>
            <!-- <p id="TYPE">-</p> -->
        </div>
        <div class="w3-col s1 w3-center w3-blue w3-border-right">
            <p id="size">SIZE</p>
        </div>
        <div class="w3-col s1  w3-center w3-border-right">
            <p id="OPID">-</p>
        </div>
        <div class="w3-col s7 w3-center w3-left-align">
            <div class="defcontain">
            </div>
        </div>
    </div>
    <!-- END-bodyPart1Div -->

    <!-- bodyPart2Div -->
    <div class="w3-row ">
        <!-- left -->
        <form id="form1" action="outputEntry.php" method="post">
            <div class="w3-col s4  w3-center w3-border-right ">
                <div class="w3-panel ">
                    <input id="btnAddFiveA" type="button" class="w3-button w3-red" value="-5"
                        style="width:45%;height:50px;" onclick="onAddQty(this.value)">
                    <input id="btnAddFiveB" type="button" class="w3-button w3-green" value="+5"
                        style="width:45%;height:50px;" onclick="onAddQty(this.value)">
                    <input id="btnAddOneA" type="button" class="w3-button w3-red" value="-1"
                        style="width:45%;height:50px;margin-top:15px;" onclick="onAddQty(this.value)">
                    <input id="btnAddOneB" type="button" class="w3-button w3-green" value="+1"
                        style="width:45%;height:50px;margin-top:15px;" onclick="onAddQty(this.value)">
                </div>
                <div class="w3-panel w3-xlarge">
                    <span id="qty"> 1 </span>
                </div>
                <div class="w3-panel ">
                    <input id="btnSave" type="button" class="w3-button w3-black" value="DONE"
                        style="width:90%;height:50px;" onclick="onModalReject()">
                    <input id="btnSave1" type="button" class="w3-button w3-red" value="DONE"
                        style="width:90%;height:50px; display:none; margin-left: 20px;">
                </div>
            </div>
        </form>
        <!--END-left -->

        <!-- defect right -->
        <div class="w3-col s8  w3-center ">
            <!-- Size Dispaly  -->
            <div class="w3-panel" id="idSizeDiv">
            </div>
            <!-- End-Size Dispaly  -->
            <!-- Reject Operration w3-sidebar -->
            <div class="w3-sidebar w3-bar-block w3-blue-grey w3-card " style="width:11%;display:none;overflow: auto;"
                id="rejOpDev">
                <!-- <h5 class="w3-bar-item w3-text-yellow" style="text-decoration: underline;">OPERATION</h5>
                                    <h5 class="w3-bar-item w3-text-yellow" style="text-decoration: underline;">OPERATION</h5> -->
                <div class="w3-row">
                    <input class="w3-radio" type="radio" name="gender" value="male" onclick="onDefectCat(1)">
                    <label>A:O</label>
                    <input class="w3-radio" type="radio" name="gender" value="female" onclick="onDefectCat(2)">
                    <label>P:Z</label>
                </div>
                <br>
                <div id="rejOpDiv"></div>
                <br> <br> <br> <br> <br> <br> <br> <br> <br> <br>
            </div>
            <div class="w3-padding" id="rejListDev" style="margin-left:23%;display:none;overflow:auto">
                <div id="opid1" class="w3-container city" style="overflow:auto">
                </div>
            </div>
            <!-- End-Reject Operration  -->
        </div>
        <!--END-defect right -->

        <!-- reject right -->
        <div class="w3-col s8  w3-center ">
            <!-- Size Dispaly  -->
            <div class="w3-panel" id="idSizeDiv">
            </div>
            <!-- End-Size Dispaly  -->
            <!-- Reject Operration w3-sidebar -->
            <div class="w3-sidebar w3-bar w3-blue-grey w3-card " style="width:11%;display:none;overflow: auto;"
                id="rejmain">
                <br> <br> <br> <br> <br> <br> <br> <br> <br> <br>
            </div>
            <div class="w3-padding" id="rejsub" style="display:none;overflow:auto">
            </div>
            <!-- End-Reject Operration  -->
        </div>
        <!--END-reject right -->
    </div>

    <div class="time-slot-container w3-row w3-blue-grey" style="padding-bottom: 80px; margin-right:5px;">
        <p><strong>Please select a time slot:</strong></p>
        <div class="time-slot-grid">
            <button class="time-slot-btn" value="8" onclick="selectTimeSlot(this)">08-09</button>
            <button class="time-slot-btn" value="9" onclick="selectTimeSlot(this)">09-10</button>
            <button class="time-slot-btn" value="10" onclick="selectTimeSlot(this)">10-11</button>
            <button class="time-slot-btn" value="11" onclick="selectTimeSlot(this)">11-12</button>
            <button class="time-slot-btn" value="12" onclick="selectTimeSlot(this)">12-13</button>
            <button class="time-slot-btn" value="13" disabled
                style="background-color: red;">13-14</button>
            <button class="time-slot-btn" value="14" onclick="selectTimeSlot(this)">14-15</button>
            <button class="time-slot-btn" value="15" onclick="selectTimeSlot(this)">15-16</button>
            <button class="time-slot-btn" value="16" onclick="selectTimeSlot(this)">16-17</button>
            <button class="time-slot-btn" value="17" onclick="selectTimeSlot(this)">17-18</button>
            <button class="time-slot-btn" value="18" onclick="selectTimeSlot(this)">18-19</button>
            <button class="time-slot-btn" value="19" onclick="selectTimeSlot(this)">19-20</button>
            <button class="time-slot-btn" value="20" onclick="selectTimeSlot(this)">20-21</button>
            <button class="time-slot-btn" value="21" onclick="selectTimeSlot(this)">21-22</button>
            <button class="time-slot-btn" value="22" onclick="selectTimeSlot(this)">22-23</button>
            <button class="time-slot-btn" value="23" onclick="selectTimeSlot(this)">23-24</button>
        </div>
    </div>

    <!-- Hidden Time Slot Value -->
    <span id="idTimeSlot" style="display: none;">-</span>


    <!--footer -->
    <div class="w3-row w3-blue-grey w3-bottom">
        <div onclick="onPreviousPage(1)" class="w3-col s2  w3-center w3-border-right w3-hover-dark-grey"
            style="cursor: pointer">
            <p>
                < BACK </p>
        </div>
        <div onclick="onMYBOX()" class="w3-col s2  w3-center w3-hover-dark-grey w3-border-right"
            style="cursor: pointer ;">
            <p>MY-BOX</p>
        </div>
        <div class="w3-col s2 w3-blue-grey w3-center w3-border-right">
            <p>LINENO:<span id="idLINE"><?PHP echo $vLINE ?></span></p>
        </div>
        <div class="w3-col s2  w3-center w3-border-right">
            <p>USERID:<span id="UID"><?PHP echo $vUID ?></span></p>
        </div>
        <div class="w3-col s2  w3-center w3-border-right">
            <p id="BUDAT"><?PHP echo $vDATE ?></p>
        </div>
        <div onclick="onPreviousPage(2)" class="w3-col s2  w3-center w3-hover-dark-grey" style="cursor: pointer;">
            <P>EXIT</P>
        </div>
    </div>
    <!--footer -->

    <!--Modal Reject Code-->
    <div id="id01" class="w3-modal">

        <!--w3-Modal Div-->
        <div class="w3-modal-content w3-card-4">
            <div class="w3-row w3-container">
                <div class="w3-col s3 w3-white w3-center">
                    <input type="button" class="w3-button w3-light-green" value="CUTTING" style="width:100%">
                    <div style="height:10px"></div> <!-- spacer -->
                    <input type="button" class="w3-button w3-light-green" value="SEWING" style="width:100%">
                    <div style="height:10px"></div> <!-- spacer -->
                    <input type="button" class="w3-button w3-light-green" value="FNISHING" style="width:100%">
                </div>
                <div class="w3-col s1 w3-white w3-center ">
                </div>
                <div class="w3-col s8 w3-white w3-center ">
                    <div class="w3-container">
                        <header class="w3-container w3-teal">
                            <span onclick="document.getElementById('id01').style.display='none'"
                                class="w3-button w3-display-topright">&times;</span>
                            <h6>Defect Code List (DCL)</h6>
                        </header>
                        <table class="w3-table-all  w3-striped w3-hoverable w3-card-4" id="Table1">
                            <thead>
                                <tr class="w3-light-grey">
                                    <th>Select</th>
                                    <th>Reject Name</th>
                                </tr>
                            </thead>
                            <tbody id="Table1Body">
                            </tbody>
                        </table>
                    </div>
                    <footer class="w3-container w3-teal">
                        <p>END</p>
                    </footer>
                </div>
            </div>
        </div>
        <!--End-w3-Modal Div-->

    </div>
    <!--END-Modal Reject Code-->

    <!--Modal myBOX-->
    <!--modal country -->
    <div id="id02" class="w3-modal">
        <div class="w3-modal-content">
            <header class="w3-container w3-blue-grey">
                <span onclick="document.getElementById('id02').style.display='none'"
                    class="w3-button w3-display-topright" style="margin-top: 5px;">&times;</span>
                <p>MY-BOX Details.</p>
            </header>
            <div class="w3-row">
                <!--START:DataGrid LineWise -->
                <table class="w3-table-all  w3-striped w3-hoverable" id="tblmyBOX">
                    <thead>
                        <tr class="w3-light-grey">
                            <th>Line</th>
                            <th>SO</th>
                            <th>Buyer</th>
                            <th>Style</th>
                            <th>Color</th>
                            <th>Size</th>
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
    <!--modal country -->
    <!--END-Modal myBOX-->

    <!--For toast message-->
    <div id="snackbar"></div>

</body>

</html>