<?php session_start();
include 'config.php';
$lineNo = $_SESSION['lineNo'];
$floor = $_SESSION['Floor']; ?>
<!DOCTYPE html>
<html>

<head>
    <link rel="stylesheet" type="text/css" href="css/w3.css">
    </link>
    <script src="jquery.min.js"></script>
    <style>
        .linechange-alert-backdrop {
            position: fixed;
            inset: 0;
            z-index: 50000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background: rgba(0, 0, 0, .45);
        }
        .linechange-alert {
            width: min(420px, 100%);
            padding: 28px 30px 24px;
            border-radius: 8px;
            background: #fff;
            color: #545454;
            text-align: center;
            box-shadow: 0 8px 30px rgba(0, 0, 0, .25);
            font-family: Arial, sans-serif;
        }
        .linechange-alert-icon {
            display: flex;
            width: 76px;
            height: 76px;
            margin: 0 auto 18px;
            align-items: center;
            justify-content: center;
            border: 4px solid #d9d9d9;
            border-radius: 50%;
            font-size: 48px;
            line-height: 1;
        }
        .linechange-alert-icon.success { border-color: #a5dc86; color: #a5dc86; }
        .linechange-alert-icon.error { border-color: #f27474; color: #f27474; }
        .linechange-alert-icon.warning { border-color: #facea8; color: #f8bb86; }
        .linechange-alert-title { margin: 0 0 10px; font-size: 26px; font-weight: 600; }
        .linechange-alert-message { margin: 0 0 24px; font-size: 16px; line-height: 1.5; overflow-wrap: anywhere; }
        .linechange-alert-actions { display: flex; justify-content: center; gap: 10px; }
        .linechange-alert-button {
            min-width: 88px;
            padding: 10px 18px;
            border: 0;
            border-radius: 4px;
            color: #fff;
            font-size: 15px;
            cursor: pointer;
        }
        .linechange-alert-confirm { background: #3085d6; }
        .linechange-alert-cancel { background: #aaa; }
    </style>
    <script language="javascript" type="text/javascript">
        var gvCurrDate;
        var deletedTIDs = {};
        function isDeletedTID(tid) { return !!deletedTIDs[String(tid)]; }
        function showLineChangeAlert(options) {
            options = options || {};
            return new Promise(function(resolve) {
                var backdrop = document.createElement('div');
                backdrop.className = 'linechange-alert-backdrop';

                var dialog = document.createElement('div');
                dialog.className = 'linechange-alert';
                dialog.setAttribute('role', 'alertdialog');
                dialog.setAttribute('aria-modal', 'true');

                var icon = document.createElement('div');
                icon.className = 'linechange-alert-icon ' + (options.icon || 'warning');
                icon.textContent = options.icon === 'success' ? '?' : (options.icon === 'error' ? '×' : '!');

                var title = document.createElement('h2');
                title.className = 'linechange-alert-title';
                title.textContent = options.title || 'Notice';

                var message = document.createElement('p');
                message.className = 'linechange-alert-message';
                message.textContent = options.message || '';

                var actions = document.createElement('div');
                actions.className = 'linechange-alert-actions';
                var confirmButton = document.createElement('button');
                confirmButton.type = 'button';
                confirmButton.className = 'linechange-alert-button linechange-alert-confirm';
                confirmButton.textContent = options.confirmText || 'OK';
                actions.appendChild(confirmButton);

                var cancelButton = null;
                if (options.showCancel) {
                    cancelButton = document.createElement('button');
                    cancelButton.type = 'button';
                    cancelButton.className = 'linechange-alert-button linechange-alert-cancel';
                    cancelButton.textContent = options.cancelText || 'Cancel';
                    actions.appendChild(cancelButton);
                }

                dialog.appendChild(icon);
                dialog.appendChild(title);
                dialog.appendChild(message);
                dialog.appendChild(actions);
                backdrop.appendChild(dialog);

                function close(confirmed) {
                    if (autoCloseTimer) {
                        clearTimeout(autoCloseTimer);
                    }
                    document.removeEventListener('keydown', onKeyDown);
                    if (backdrop.parentNode) backdrop.parentNode.removeChild(backdrop);
                    resolve(confirmed);
                }
                function onKeyDown(event) {
                    if (event.key === 'Escape' && options.showCancel) close(false);
                    if (event.key === 'Enter') close(true);
                }

                confirmButton.addEventListener('click', function() { close(true); });
                if (cancelButton) cancelButton.addEventListener('click', function() { close(false); });
                backdrop.addEventListener('click', function(event) {
                    if (event.target === backdrop && options.showCancel) close(false);
                });
                document.addEventListener('keydown', onKeyDown);
                document.body.appendChild(backdrop);
                confirmButton.focus();
                var autoCloseTimer = options.timer > 0
                    ? setTimeout(function() { close(true); }, options.timer)
                    : null;
            });
        }
        function requestRecordDelete(tid, row) {
            showLineChangeAlert({
                icon: 'warning',
                title: 'Are you sure?',
                message: 'This record will be deleted. This action cannot be undone.',
                confirmText: 'Delete',
                cancelText: 'Cancel',
                showCancel: true
            }).then(function(confirmed) {
                if (!confirmed) return;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxLineChange.php',
                    data: { opid: 45, TID: tid },
                    success: function(resp) {
                        processDeleteResponse(resp, function() {
                            try {
                                document.getElementById('id04').style.display = 'none';
                            } catch (e) {}
                            markRowDeleted(row, tid);
                        });
                    },
                    error: function(xhr, status, error) {
                        showLineChangeAlert({
                            icon: 'error',
                            title: 'Delete failed',
                            message: error || status || 'Could not complete the delete request.'
                        });
                    }
                });
            });
        }
        function applyDeletedMarks() {
            $('#cinnputtbl tbody tr').each(function() {
                var $r = $(this), tid = $r.children('td').first().text().trim();
                if ($r.attr('data-deleted') === '1') { deletedTIDs[String(tid)] = true; }
                if ($r.attr('data-deleted') === '1' || isDeletedTID(tid)) {
                    $r.addClass('rdel').attr('data-deleted', '1');
                }
            });
        }
        function markRowDeleted($row, tid) {
            if ($row && $row.length) { $row.addClass('rdel').attr('data-deleted', '1'); }
            if (tid) { deletedTIDs[String(tid)] = true; }
        }
        function processDeleteResponse(resp, onDeleted) {
            var message = (resp === null || resp === undefined) ? '' : ('' + resp).trim();
            var isBlocked = message.indexOf('NO_DELETE') === 0;
            if (isBlocked) {
                message = message.replace(/^NO_DELETE:\s*/, '');
            }
            var isFailure = isBlocked || /^(Error|Warning|Delete failed|Cannot delete)/i.test(message);
            showLineChangeAlert({
                icon: isFailure ? 'error' : 'success',
                title: isFailure ? 'Delete failed' : 'Deleted successfully',
                message: message || (isFailure ? 'Could not delete this record.' : 'Record deleted successfully.'),
                timer: isFailure ? 0 : 3000
            }).then(function() {
                if (!isFailure && typeof onDeleted === 'function') onDeleted();
            });
        }
        $(document).ready(function() {
            // Disable future dates
            let today = new Date().toISOString().split("T")[0];
            document.getElementById("idate").setAttribute("max", today);

            onInputFilter();
            onDateLoad();
            $(document).on('click', '#cinnputtbl tbody tr.histrow, #cinnputtbl tbody tr[data-histrow="1"], #cinnputtbl tbody tr.rdel, #cinnputtbl tbody tr[data-deleted="1"]', function(e) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            });
            $("#cinnputtbl tbody").click(function(e) {
                var $histRow = $(e.target).closest('tr');
                if ($histRow.length && ($histRow.hasClass('histrow') || $histRow.attr('data-histrow') === '1')) {
                    return;
                }
                var rollTID = $histRow.children('td').first().text().trim();
                if ($histRow.attr('data-deleted') === '1' || $histRow.hasClass('rdel') || isDeletedTID(rollTID)) {
                    if (rollTID) { deletedTIDs[String(rollTID)] = true; }
                    $histRow.addClass('rdel').attr('data-deleted', '1');
                    return;
                }
                onChanleClear();
                // If user clicked the TID cell (first column), show Cancel Date modal
                try {
                    var $tdClicked = $(e.target).closest('td');
                    var tdIndex = $tdClicked.index();
                    if (tdIndex === 0) {
                        var $trForTID = $(e.target).closest('tr'),
                            rowIdForTID = ($trForTID).attr("id");
                        var RowForTID = document.getElementById(rowIdForTID);
                        if (RowForTID) {
                            var CellsForTID = RowForTID.getElementsByTagName("td");
                            var TIDNOclick = CellsForTID[0].innerText;
                            // fetch current date info for this TID (reuse opid=39)
                            var opid = 39;
                            $.ajax({
                                type: 'POST',
                                url: 'ajaxLineChange.php',
                                data: {
                                    opid: opid,
                                    TID: TIDNOclick
                                },
                                success: function(msg) {
                                    var data = null;
                                    try {
                                        data = (typeof msg === 'object') ? msg : JSON.parse(msg);
                                    } catch (e) {
                                        data = null;
                                    }
                                    if (data && Object.keys(data).length > 0) {
                                        document.getElementById("mdIDate").value = data.BUDAT || '';
                                        document.getElementById("mdTID").value = TIDNOclick;
                                        var infoHtml = '<table class="w3-table w3-small">' +
                                            '<tr><td><b>SO</b></td><td>' + (data.SONO || '') + '</td></tr>' +
                                            '<tr><td><b>Buyer</b></td><td>' + (data.BUYER || '') + '</td></tr>' +
                                            '<tr><td><b>Style</b></td><td>' + (data.STYLE || '') + '</td></tr>' +
                                            '<tr><td><b>Color</b></td><td>' + (data.COLOR || '') + '</td></tr>' +
                                            '<tr><td><b>Type</b></td><td>' + (data.P_PRO_TYPE || '') + '</td></tr>' +
                                            '<tr><td><b>Size</b></td><td>' + (data.SIZE || '') + '</td></tr>' +
                                            '<tr><td><b>Qty</b></td><td>' + (data.QTY || '') + '</td></tr>' +
                                            '<tr><td><b>TID</b></td><td>' + (TIDNOclick || '') + '</td></tr>' +
                                            '<tr><td><b>Date</b></td><td>' + (data.BUDAT || '') + '</td></tr>' +
                                            '</table>';
                                        document.getElementById('mdInfo').innerHTML = infoHtml;
                                        try {
                                            document.querySelector('#id04 .w3-col.s11 p').innerText = 'Delete Entire Data For TID ' + TIDNOclick;
                                        } catch (e) {}
                                        var btn = document.getElementById('mdActionBtn');
                                        btn.value = 'Delete';
                                        btn.onclick = function() {
                                            requestRecordDelete(TIDNOclick, $trForTID);
                                        };
                                    } else {
                                        document.getElementById("mdIDate").value = msg;
                                        document.getElementById("mdTID").value = TIDNOclick;
                                    }
                                    document.getElementById('id04').style.display = 'block';
                                    resetId04Style();
                                    centerModal('#id04');
                                }
                            });
                        }
                        return;
                    }
                } catch (e) {}
                //for country selection
                var chkCountry = document.getElementById("idCCnt");
                if (chkCountry.checked) {
                    var $tr = $(e.target).closest('tr'),
                        rowId = ($tr).attr("id"); // Here you can capture the row id of clicked cell.
                    var Row = document.getElementById(rowId);
                    var Cells = Row.getElementsByTagName("td");
                    var TIDNO = Cells[0].innerText;
                    var CNTCC = Cells[17].innerText;
                    var opid = 41;
                    $.ajax({
                        type: 'POST',
                        url: 'ajaxLineChange.php',
                        data: {
                            opid: opid
                        },
                        success: function(html) {
                            $('#sidTCC').html(html);
                        }
                    });

                    document.getElementById("mdTIDCnt").value = TIDNO;
                    document.getElementById("mdIDFCC").value = CNTCC;
                    document.getElementById('id05').style.display = 'block';
                    return;
                }
                var chkDate = document.getElementById("idCDate");
                if (chkDate.checked) {
                    var $tr = $(e.target).closest('tr'),
                        rowId = ($tr).attr("id"); // Here you can capture the row id of clicked cell.
                    var Row = document.getElementById(rowId);
                    var Cells = Row.getElementsByTagName("td");
                    var TIDNO = Cells[0].innerText;
                    var opid = 39;
                    $.ajax({
                        type: 'POST',
                        url: 'ajaxLineChange.php',
                        data: {
                            opid: opid,
                            TID: TIDNO
                        },
                        success: function(msg) {
                            var data = null;
                            try {
                                data = (typeof msg === 'object') ? msg : JSON.parse(msg);
                            } catch (e) {
                                data = null;
                            }
                            if (data && Object.keys(data).length > 0) {
                                document.getElementById("mdIDate").value = data.BUDAT || '';
                            } else {
                                document.getElementById("mdIDate").value = msg;
                            }
                            document.getElementById('mdInfo').innerHTML = '';
                            var btn = document.getElementById('mdActionBtn');
                            if (btn) {
                                btn.value = 'Transfer';
                                btn.onclick = onTransferDate;
                            }
                        }
                    });
                    document.getElementById("mdTID").value = TIDNO;
                    document.getElementById('id04').style.display = 'block';
                    resetId04Style();
                    centerModal('#id04');
                    return;
                }

                var chkDocNo = document.getElementById("idCDoc");
                if (chkDocNo.checked) {
                    onLineLoad();
                    var $tr = $(e.target).closest('tr'),
                        rowId = ($tr).attr("id"); // Here you can capture the row id of clicked cell.
                    var Row = document.getElementById(rowId);
                    var Cells = Row.getElementsByTagName("td");
                    var docNo = Cells[12].innerText;
                    var docNoYear = Cells[13].innerText;
                    document.getElementById("mdDocNo").value = docNo;
                    document.getElementById("mdDocNoYear").value = docNoYear;
                    document.getElementById('id03').style.display = 'block';
                    return;
                }


                var chkDefChange = document.getElementById("idDefChange");
                if (chkDefChange.checked) {
                    var $tr = $(e.target).closest('tr'),
                        rowId = ($tr).attr("id"); // Here you can capture the row id of clicked cell.
                    var Row = document.getElementById(rowId);
                    var Cells = Row.getElementsByTagName("td");
                    var mtype = Cells[8].innerText;
                    if (mtype == 'DEFECT' || mtype == 'DEF') {
                        var mtid = Cells[0].innerText;
                        var mtidRef = Cells[16].innerText;
                        //document.getElementById('idOUTID').innerHTML = `Defect count details:(id:${mtid})`;
                        document.getElementById('idOUTID').innerHTML = mtid;
                        document.getElementById('idOUTIDRef').innerHTML = mtidRef;
                        var opid = 35;
                        $.ajax({
                            type: 'POST',
                            url: 'ajaxLineChange.php',
                            data: {
                                opid: opid,
                                outid: mtid
                            },
                            success: function(html) {
                                $('#cdefbody').html(html);
                            }
                        });
                        var opid = 36;
                        $.ajax({
                            type: 'POST',
                            url: 'ajaxLineChange.php',
                            data: {
                                opid: opid,
                                outid: mtid
                            },
                            success: function(html) {
                                $('#idDefCount').html(html);
                            }
                        });
                        document.getElementById('id02').style.display = 'block';
                    } else {
                        alert('This is not defect');
                    }
                } else {
                    var $tr = $(e.target).closest('tr'),
                        rowId = ($tr).attr("id"); // Here you can capture the row id of clicked cell.
                    var Row = document.getElementById(rowId);
                    var Cells = Row.getElementsByTagName("td");
                    var mtid = Cells[0].innerText;
                    var mso = Cells[1].innerText;
                    var mbuyer = Cells[2].innerText;
                    var mstyle = Cells[3].innerText;
                    var mcolor = Cells[4].innerText;
                    var mptype = Cells[5].innerText;
                    var mlineno = document.getElementById("lineno").innerText;
                    var mfloor = document.getElementById("floor").innerText;
                    var msize = Cells[6].innerText;
                    var mqty = Cells[7].innerText;
                    var mwip = Cells[15].innerText;
                    var mnop = Cells[9].innerText;
                    var mtyp = Cells[8].innerText;
                    document.getElementById("mtid").innerText = mtid;
                    document.getElementById("mso").innerText = mso;
                    document.getElementById("mbuyer").innerText = mbuyer;
                    document.getElementById("mstyle").innerText = mstyle;
                    document.getElementById("mcolor").innerText = mcolor;
                    (function() {
                        var p = (mptype || '').toString().trim();
                        var buyer = (mbuyer || '').toString().trim();
                        if (p.indexOf('|') !== -1) {
                            var parts = p.split('|');
                            p = parts[parts.length - 1].trim();
                        }
                        if (buyer && p.toUpperCase().endsWith(buyer.toUpperCase())) {
                            p = p.substring(0, p.length - buyer.length).trim();
                        }
                        document.getElementById("mmPType").value = p;
                    })();
                    document.getElementById("mmlineno").innerText = mlineno;
                    document.getElementById("mmfloor").innerText = mfloor;
                    document.getElementById("mmsize").innerText = msize;
                    document.getElementById("mmmColor").innerText = mcolor;
                    document.getElementById("mmmSO").innerText = mso;
                    // populate change-form inputs so the modal reflects the clicked row exactly
                    if (document.getElementById('mmSO')) document.getElementById('mmSO').value = mso;
                    if (document.getElementById('mmSO1')) document.getElementById('mmSO1').value = mbuyer;
                    if (document.getElementById('mmSO2')) document.getElementById('mmSO2').value = mstyle;
                    if (document.getElementById('mmSO3')) document.getElementById('mmSO3').value = mnop;
                    document.getElementById("mmqty").innerText = mqty;
                    document.getElementById("mwip").innerText = mwip;
                    document.getElementById("mnop").innerText = mnop;
                    // set original document refs for later inserts
                    if (document.getElementById("mMBLNR")) {
                        document.getElementById("mMBLNR").value = Cells[12].innerText;
                    }
                    if (document.getElementById("mMJAHR")) {
                        document.getElementById("mMJAHR").value = Cells[13].innerText;
                    }
                    if (document.getElementById("mZEILE")) {
                        document.getElementById("mZEILE").value = Cells[14].innerText;
                    }
                    document.getElementById("mtyp").innerText = mtyp;

                    var fullDateTime = Cells[11].innerText; // Example: "23/03/2025 8:00:00"
                    // Extract the time part (splitting by space)
                    var timePart = fullDateTime.split(" ")[1]; // "8:00:00"
                    // Extract only the hour (splitting by ":")
                    var hour = timePart.split(":")[0]; // "8"

                    document.getElementById("mmhour").innerText = hour; // Display the hour


                    onLineLoad();
                    onChangeSZE(mso);
                    onChangeCLR(mso, mcolor); // Use header mtype (LIN / LOUT / FIN / PACK) to tell server which WIP logic to use
                    var opCategory = document.getElementById("mtype").innerText || '';
                    try {
                        if (opCategory === 'LIN') {
                            // Change Input: open full-size editor with sizes table
                            loadModalSizes(mso, opCategory, mbuyer, mstyle, mcolor, mptype);
                            document.getElementById('id01').style.display = 'block';
                            centerModal('#id01');
                        } else {
                            // For Change Sewing / PAD Sewing / Packing show compact cancel/details modal (reuse id04)
                            var opid = 39;
                            $.ajax({
                                type: 'POST',
                                url: 'ajaxLineChange.php',
                                data: {
                                    opid: opid,
                                    TID: mtid
                                },
                                success: function(msg) {
                                    var data = null;
                                    try {
                                        data = (typeof msg === 'object') ? msg : JSON.parse(msg);
                                    } catch (e) {
                                        data = null;
                                    }
                                    if (data && Object.keys(data).length > 0) {
                                        document.getElementById("mdIDate").value = data.BUDAT || '';
                                        document.getElementById("mdTID").value = mtid;
                                        var infoHtml = '<table class="w3-table w3-small">' +
                                            '<tr><td><b>SO</b></td><td>' + (data.SONO || '') + '</td></tr>' +
                                            '<tr><td><b>Buyer</b></td><td>' + (data.BUYER || '') + '</td></tr>' +
                                            '<tr><td><b>Style</b></td><td>' + (data.STYLE || '') + '</td></tr>' +
                                            '<tr><td><b>Color</b></td><td>' + (data.COLOR || '') + '</td></tr>' +
                                            '<tr><td><b>Type</b></td><td>' + (data.P_PRO_TYPE || '') + '</td></tr>' +
                                            '<tr><td><b>Size</b></td><td>' + (data.SIZE || '') + '</td></tr>' +
                                            '<tr><td><b>Qty</b></td><td>' + (data.QTY || '') + '</td></tr>' +
                                            '<tr><td><b>TID</b></td><td>' + (mtid || '') + '</td></tr>' +
                                            '<tr><td><b>Date</b></td><td>' + (data.BUDAT || '') + '</td></tr>' +
                                            '</table>';
                                        document.getElementById('mdInfo').innerHTML = infoHtml;
                                        try {
                                            document.querySelector('#id04 .w3-col.s11 p').innerText = 'Delete Entire Data For TID ' + mtid;
                                        } catch (e) {}
                                        var btn = document.getElementById('mdActionBtn');
                                        if (btn) {
                                            btn.value = 'Delete';
                                            btn.onclick = function() {
                                                requestRecordDelete(mtid, $tr);
                                            };
                                        }
                                    } else {
                                        document.getElementById("mdIDate").value = msg;
                                        document.getElementById("mdTID").value = mtid;
                                    }
                                    document.getElementById('id04').style.display = 'block';
                                    resetId04Style();
                                    centerModal('#id04');
                                }
                            });
                        }
                    } catch (e) {
                        console && console.log(e);
                    }
                } // end else part

            });
        });


        function onDateLoad() {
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
                    gvCurrDate = chunks[1] + '/' + chunks[0] + '/' + chunks[2];
                    document.getElementById("idate").value = formattedDate;
                    document.getElementById("mdCDate").value = formattedDate;
                }
            });
        }

        function onTransfer() {

            var TDOC = document.getElementById("mdDocNo").value;
            var TDYR = document.getElementById("mdDocNoYear").value;
            var TLNE = document.getElementById("mdlineno").value;
            var TUID = document.getElementById("idUID").innerText;
            var opid = 38;

            $.ajax({
                type: 'POST',
                url: 'ajaxLineChange.php',
                data: {
                    opid: opid,
                    TDOC: TDOC,
                    TDYR: TDYR,
                    TLNE: TLNE,
                    TUID: TUID
                },
                success: function(msg) {
                    var $msg = $("#mdMsg");
                    $msg.removeClass('w3-red')
                        .addClass('w3-green')
                        .html("Transfer document successful")
                        .slideDown();
                    setTimeout(function() {
                        $msg.slideUp();
                        $('#id03').hide();
                    }, 1500);
                }
            });
        }

        function onLineLoad() {
            var opid = 31;
            $.ajax({
                type: 'POST',
                url: 'ajaxLineChange.php',
                data: {
                    opid: opid
                },
                success: function(html) {
                    $('#mlineno').html(html);
                    $('#mdlineno').html(html);
                }
            });
        }

        function onFloorLoad() {
            var opid = 49;
            $.ajax({
                type: 'POST',
                url: 'ajaxLineChange.php',
                data: {
                    opid: opid
                },
                success: function(html) {
                    $('#mfloor').html(html);
                }
            });
        }

        function onClickBtn(param) {
            if (param === 1) {
                document.getElementById("input1").style.backgroundColor = "red";
                document.getElementById("output").style.backgroundColor = "white";
                document.getElementById("fin").style.backgroundColor = "white";
                document.getElementById("packing").style.backgroundColor = "white"; // Reset Packing button
                document.getElementById("mtype").innerText = "LIN";
                onGetLineIn(1);
            } else if (param === 2) {
                document.getElementById("output").style.backgroundColor = "red";
                document.getElementById("input1").style.backgroundColor = "white";
                document.getElementById("fin").style.backgroundColor = "white";
                document.getElementById("packing").style.backgroundColor = "white"; // Reset Packing button
                document.getElementById("mtype").innerText = "LOUT";
                onGetLineIn(2);
            } else if (param === 3) {
                document.getElementById("fin").style.backgroundColor = "red";
                document.getElementById("input1").style.backgroundColor = "white";
                document.getElementById("output").style.backgroundColor = "white";
                document.getElementById("packing").style.backgroundColor = "white"; // Reset Packing button
                document.getElementById("mtype").innerText = "FIN";
                onGetLineIn(3);
            } else if (param === 4) {
                document.getElementById("packing").style.backgroundColor = "red";
                document.getElementById("input1").style.backgroundColor = "white";
                document.getElementById("output").style.backgroundColor = "white";
                document.getElementById("fin").style.backgroundColor = "white";
                document.getElementById("mtype").innerText = "PACK"; // New type for Packing
                onGetLineIn(4); // Fetch data for Packing
            }
        }

        function onGetLineIn(param) {
            var opid = param;
            var idate = document.getElementById("idate").value;
            var docNum = document.getElementById("myInputChange").value;
            var chistory = document.getElementById("idCHistory");
            var CHIS = 0;
            if (chistory.checked) {
                CHIS = 1;
            }
            $.ajax({
                type: 'POST',
                url: 'ajaxLineChange.php',
                data: {
                    opid: opid,
                    idate: idate,
                    DOCNUM: docNum,
                    CHIS: CHIS
                },
                success: function(html) {
                    $('#cinput').html(html);
                    applyDeletedMarks();
                }
            });
            if (opid == 4) {
                document.getElementById('lineRow').style.display = 'none';
                document.getElementById('floorRow').style.display = '';
                onFloorLoad(); // loads floors from DB
            } else {
                document.getElementById('lineRow').style.display = '';
                document.getElementById('floorRow').style.display = 'none';
            }

        }

        function onChangeAll(param) {
            if ((document.getElementById("mcall").checked) == true) {
                document.getElementById("mcqty").checked = true;
                document.getElementById("mcsize").checked = true;
                document.getElementById("mclineno").checked = true;
                document.getElementById("mcfloor").checked = true;
                document.getElementById("mmcColor").checked = true;
                document.getElementById("mmcSO").checked = true;
                document.getElementById("mchour").checked = true;

                // If modal size rows are present, mark all row-select checkboxes
                try {
                    $('#modalSizeBody .row-select').prop('checked', true);
                    recalcBothTotals();
                } catch (e) {}

            } else {
                if ((document.getElementById("mcall").checked) == false) {
                    document.getElementById("mcqty").checked = false;
                    document.getElementById("mcsize").checked = false;
                    document.getElementById("mclineno").checked = false;
                    document.getElementById("mcfloor").checked = false;
                    document.getElementById("mmcColor").checked = false;
                    document.getElementById("mmcSO").checked = false;
                    document.getElementById("mchour").checked = false;
                    try {
                        $('#modalSizeBody .row-select').prop('checked', false);
                        recalcBothTotals();
                    } catch (e) {}
                }
            }
        }

        function handleAjaxResponse(html) {
            try {
                $('#msg').html(html);
                var text = $('<div>').html(html).text();
                if (text.indexOf('Insufficient WIP') !== -1) {
                    alert(text);
                    return;
                }
                if (text.indexOf('Input change successful') !== -1 && !window._lineChangeSuccessShown) {
                    window._lineChangeSuccessShown = true;
                    alert('Input change successful');
                    var ids = ['id04', 'id01', 'id02', 'id03', 'id05'];
                    ids.forEach(function(i) {
                        try {
                            document.getElementById(i).style.display = 'none';
                        } catch (e) {}
                    });
                    try {
                        onClear();
                    } catch (e) {}
                    setTimeout(function() {
                        window._lineChangeSuccessShown = false;
                    }, 1500);
                }
                if (text.indexOf('Quantity changed successfully') !== -1 && !window._lineChangeSuccessShown) {
                    window._lineChangeSuccessShown = true;
                    alert(text);
                    try {
                        onClear();
                    } finally {
                        setTimeout(function() {
                            window._lineChangeSuccessShown = false;
                        }, 1500);
                    }
                }
            } catch (e) {
                $('#msg').html(html);
            }
        }

        function onUpdatee() {
            var OQTY = document.getElementById("mmqty").innerText;
            var OSZE = document.getElementById("mmsize").innerText;
            var OCLR = document.getElementById("mmmColor").innerText;
            var OSTY = document.getElementById("mstyle").innerText;
            var OBUY = document.getElementById("mbuyer").innerText;
            var OSNO = document.getElementById("mmmSO").innerText;
            var OLIN = document.getElementById("mmlineno").innerText;
            var OFLR = document.getElementById("mmfloor").innerText;
            var OUID = document.getElementById("idUID").innerText;
            var ONOP = document.getElementById("mnop").innerText;
            var OTYP = document.getElementById("mtyp").innerText;

            var OHOUR = document.getElementById("mmhour").innerText;
            //update document.
            var mlineno = document.getElementById("mlineno").value;
            var mfloor = document.getElementById("mfloor").value;
            var msize = document.getElementById("msize").value;
            var mhour = document.getElementById("mhour").value;
            var mqty = document.getElementById("mqty").value;
            var mtid = document.getElementById("mtid").innerText;
            var mmColor = document.getElementById("mmColor").value;
            var mmSO = document.getElementById("mmSO").value;
            var TOBY = document.getElementById("mmSO1").value;
            var TOSY = document.getElementById("mmSO2").value;
            var TONP = document.getElementById("mmSO3").value;
            //type like input or output and wip
            var MVTYPE = document.getElementById("mtype").innerText;
            var MVWIP = parseInt(document.getElementById("mwip").innerText);

            // Collect per-size changes (input is panels) and apply them individually.
            // Validation: per-size change cannot exceed the displayed WIP (panels) for that size.
            var perSizeChanges = [];
            var invalidChange = false;
            $('#modalSizeBody tr').has('.change-input').each(function() {
                var $r = $(this);
                var sz = $r.find('td').eq(0).text().trim();
                var raw = ($r.find('.change-input').val() || '').toString().trim();
                if (raw === '') return; // skip empty
                // only allow digits (no signs, no decimals)
                if (!/^\d+$/.test(raw)) {
                    invalidChange = true;
                    return;
                }
                var panelsChange = parseInt(raw, 10);
                if (isNaN(panelsChange) || panelsChange <= 0) {
                    invalidChange = true;
                    return;
                }
                // available WIP (panels) for this row is stored in data-wip attribute
                var availPanels = parseFloat($r.data('wip')) || parseFloat($r.find('td').eq(1).text()) || 0;
                if (panelsChange > availPanels) {
                    alert('ERROR: Change for size ' + sz + ' available WIP (' + availPanels + ').');
                    invalidChange = true;
                    return;
                }
                // convert panels -> pieces using TONP (pieces per panel)
                var piecesPerPanel = parseInt(TONP, 10) || 1;
                var piecesQty = panelsChange * piecesPerPanel;
                perSizeChanges.push({
                    size: sz,
                    panels: panelsChange,
                    pieces: piecesQty
                });
            });
            if (invalidChange) {
                return;
            }
            if (perSizeChanges.length > 0) {
                // send one request per size using existing opid=21 logic (mqty must be in pieces)
                perSizeChanges.forEach(function(it) {
                    var payload = {
                        MBLNR: document.getElementById("mMBLNR").value,
                        MJAHR: document.getElementById("mMJAHR").value,
                        ZEILE: document.getElementById("mZEILE").value,
                        opid: 21,
                        mtid: mtid,
                        mlineno: mlineno,
                        mmSO: mmSO,
                        TOBY: TOBY,
                        TOSY: TOSY,
                        TONP: TONP,
                        mmColor: mmColor,
                        P_PRO_TYPE: (document.getElementById("mmPType") ? document.getElementById("mmPType").value : ''),
                        msize: it.size,
                        OSZE: it.size,
                        mhour: mhour,
                        // server expects pieces in mqty; we send converted pieces (panels * TONP)
                        mqty: it.pieces,
                        OQTY: OQTY,
                        OHOUR: OHOUR,
                        OCLR: OCLR,
                        OSTY: OSTY,
                        OBUY: OBUY,
                        OSNO: OSNO,
                        OLIN: OLIN,
                        OUID: OUID,
                        ONOP: ONOP,
                        OTYP: OTYP
                    };
                    $.ajax({
                        type: 'POST',
                        url: 'ajaxLineChange.php',
                        data: payload,
                        success: function(html) {
                            handleAjaxResponse(html);
                            try {
                                // find row corresponding to this size and decrement WIP/panel values (panelsChange stored in it.panels)
                                var selector = '#modalSizeBody tr[data-size="' + it.size.replace(/"/g, '\\"') + '"]';
                                var $row = $(selector);
                                if ($row.length) {
                                    // update data-wip (panels)
                                    var currentWip = parseFloat($row.data('wip')) || parseFloat($row.find('td').eq(1).text()) || 0;
                                    var newWip = currentWip - (it.panels || 0);
                                    if (newWip < 0) newWip = 0;
                                    $row.data('wip', newWip);
                                    $row.find('td').eq(1).text(newWip);
                                    // update panel column (panels * maxNOP) - we stored panel as numeric in table earlier
                                    var currentPanel = parseInt($row.find('td').eq(2).text()) || 0;
                                    var newPanel = currentPanel - Math.round((it.panels || 0) * (parseInt(TONP,10) || 1));
                                    if (newPanel < 0) newPanel = 0;
                                    $row.find('td').eq(2).text(newPanel);
                                    // clear the input and uncheck the row
                                    $row.find('.change-input').val('');
                                    $row.find('.row-select').prop('checked', false);
                                    recalcBothTotals();
                                }
                            } catch (e) {
                                console.error('Post-change UI update failed', e);
                            }
                        }
                    });
                });
                return; // done - don't run other change flows
            }

            //wip check for sewing input change
            if (MVTYPE == 'LIN' && mqty >= (MVWIP * ONOP)) {
                alert('No stock');
                return;
            }

            if (MVTYPE == 'PACK') {
                // all change for packing
                if ((document.getElementById("mcall").checked) == true) {
                    if (mfloor.length == 0) {
                        alert("ERROR.Floor is empty!");
                        return;
                    }
                    if (mmSO.length == 0) {
                        alert("ERROR.SO is empty!");
                        return;
                    }
                    if (TOBY.length == 0) {
                        alert("ERROR.Buyer is empty!");
                        return;
                    }
                    if (TOSY.length == 0) {
                        alert("ERROR.Style is empty!");
                        return;
                    }
                    if (TONP.length == 0) {
                        alert("ERROR.NOP is empty!");
                        return;
                    }
                    if (mmColor.length == 0) {
                        alert("ERROR.Color is empty!");
                        return;
                    }
                    if (msize.length == 0) {
                        alert("ERROR.Size is empty!");
                        return;
                    }
                    if (mhour.length == 0) {
                        alert("ERROR.Hour is empty!");
                        return;
                    }
                    var mqtyInt = parseInt(mqty, 10);
                    if (isNaN(mqtyInt) || mqtyInt <= 0) {
                        alert("ERROR.Quantity must be a positive integer greater than zero!");
                        return;
                    }
                    var opid = 51; // New opid for packing all changes
                    $.ajax({
                        type: 'POST',
                        url: 'ajaxLineChange.php',
                        data: {
                            opid: opid,
                            mtid: mtid,
                            mfloor: mfloor,
                            mmSO: mmSO,
                            TOBY: TOBY,
                            TOSY: TOSY,
                            TONP: TONP,
                            mmColor: mmColor,
                            msize: msize,
                            mhour: mhour,
                            mqty: mqty,
                            MBLNR: document.getElementById("mMBLNR").value,
                            MJAHR: document.getElementById("mMJAHR").value,
                            ZEILE: document.getElementById("mZEILE").value,
                            OQTY: OQTY,
                            OSZE: OSZE,
                            OHOUR: OHOUR,
                            OCLR: OCLR,
                            OSTY: OSTY,
                            OBUY: OBUY,
                            OSNO: OSNO,
                            OFLR: OFLR,
                            OUID: OUID,
                            ONOP: ONOP,
                            OTYP: OTYP
                        },
                        success: function(html) {
                            handleAjaxResponse(html);
                        }
                    });
                    return;
                }

                // floor change only for packing
                if ((document.getElementById("mcfloor").checked) == true) {
                    if (mfloor.length == 0) {
                        var msg = 'Error.Floor is empty.';
                        ToastMessage(msg);
                        return;
                    }

                    var opid = 52; // New opid for packing floor change
                    $.ajax({
                        type: 'POST',
                        url: 'ajaxLineChange.php',
                        data: {
                            opid: opid,
                            mtid: mtid,
                            mfloor: mfloor,
                            OQTY: OQTY,
                            OSZE: OSZE,
                            OHOUR: OHOUR,
                            OCLR: OCLR,
                            OSTY: OSTY,
                            OBUY: OBUY,
                            OSNO: OSNO,
                            OFLR: OFLR,
                            OUID: OUID,
                            ONOP: ONOP,
                            OTYP: OTYP
                        },
                        success: function(html) {
                            handleAjaxResponse(html);
                        }
                    });
                }

            } else {
                // all change
                if ((document.getElementById("mcall").checked) == true) {

                    if (mlineno.length == 0) {
                        alert("ERROR.Line is empty!");
                        return;
                    }
                    if (mmSO.length == 0) {
                        alert("ERROR.SO is empty!");
                        return;
                    }
                    if (TOBY.length == 0) {
                        alert("ERROR.Buyer is empty!");
                        return;
                    }
                    if (TOSY.length == 0) {
                        alert("ERROR.Style is empty!");
                        return;
                    }
                    if (TONP.length == 0) {
                        alert("ERROR.NOP is empty!");
                        return;
                    }
                    if (mmColor.length == 0) {
                        alert("ERROR.Color is empty!");
                        return;
                    }
                    if (msize.length == 0) {
                        alert("ERROR.Size is empty!");
                        return;
                    }
                    if (mhour.length == 0) {
                        alert("ERROR.Hour is empty!");
                        return;
                    }
                    var mqtyInt = parseInt(mqty, 10);
                    if (isNaN(mqtyInt) || mqtyInt <= 0) {
                        alert("ERROR.Quantity must be a positive integer greater than zero!");
                        return;
                    }
                    var opid = 21;
                    $.ajax({
                        type: 'POST',
                        url: 'ajaxLineChange.php',
                        data: {
                            MBLNR: document.getElementById("mMBLNR").value,
                            MJAHR: document.getElementById("mMJAHR").value,
                            ZEILE: document.getElementById("mZEILE").value,
                            opid: opid,
                            mtid: mtid,
                            mlineno: mlineno,
                            mmSO: mmSO,
                            TOBY: TOBY,
                            TOSY: TOSY,
                            TONP: TONP,
                            mmColor: mmColor,
                            msize: msize,
                            mhour: mhour,
                            mqty: mqty,
                            MBLNR: document.getElementById("mMBLNR").value,
                            MJAHR: document.getElementById("mMJAHR").value,
                            ZEILE: document.getElementById("mZEILE").value,
                            OQTY: OQTY,
                            OSZE: OSZE,
                            OHOUR: OHOUR,
                            OCLR: OCLR,
                            OSTY: OSTY,
                            OBUY: OBUY,
                            OSNO: OSNO,
                            OLIN: OLIN,
                            OUID: OUID,
                            ONOP: ONOP,
                            OTYP: OTYP
                        },
                        success: function(html) {
                            handleAjaxResponse(html);
                        }
                    });
                    return;
                }
                //line change
                if ((document.getElementById("mclineno").checked) == true) {
                    if (mlineno.length == 0) {
                        var msg = 'Error.Line no is empty.';
                        ToastMessage(msg)
                        return;
                    }

                    var opid = 24;
                    $.ajax({
                        type: 'POST',
                        url: 'ajaxLineChange.php',
                        data: {
                            opid: opid,
                            mtid: mtid,
                            mlineno: mlineno,
                            OQTY: OQTY,
                            OSZE: OSZE,
                            OHOUR: OHOUR,
                            OCLR: OCLR,
                            OSTY: OSTY,
                            OBUY: OBUY,
                            OSNO: OSNO,
                            OLIN: OLIN,
                            OUID: OUID,
                            ONOP: ONOP,
                            OTYP: OTYP
                        },
                        success: function(html) {
                            handleAjaxResponse(html);
                        }
                    });
                }

            }

            // so change
            if ((document.getElementById("mmcSO").checked) == true && (document.getElementById("mmcColor").checked) == true && (document.getElementById("mcsize").checked) == true) {
                if (mmSO.length == 0) {
                    alert("ERROR.SO is empty!");
                    return;
                }
                if (TOBY.length == 0) {
                    alert("ERROR.Buyer is empty!");
                    return;
                }
                if (TOSY.length == 0) {
                    alert("ERROR.Style is empty!");
                    return;
                }
                if (TONP.length == 0) {
                    alert("ERROR.NOP is empty!");
                    return;
                }
                if (mmColor.length == 0) {
                    alert("ERROR.Color is empty!");
                    return;
                }
                if (msize.length == 0) {
                    alert("ERROR.Size is empty!");
                    return;
                }


                var opid = 26;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxLineChange.php',
                    data: {
                        MBLNR: document.getElementById("mMBLNR").value,
                        MJAHR: document.getElementById("mMJAHR").value,
                        ZEILE: document.getElementById("mZEILE").value,
                        opid: opid,
                        mtid: mtid,
                        mmSO: mmSO,
                        TOBY: TOBY,
                        TOSY: TOSY,
                        TONP: TONP,
                        mmColor: mmColor,
                        msize: msize,
                        OQTY: OQTY,
                        OSZE: OSZE,
                        OHOUR: OHOUR,
                        OCLR: OCLR,
                        OSTY: OSTY,
                        OBUY: OBUY,
                        OSNO: OSNO,
                        OLIN: OLIN,
                        OFLR: OFLR,
                        OUID: OUID,
                        ONOP: ONOP,
                        OTYP: OTYP
                    },
                    success: function(html) {
                        handleAjaxResponse(html);
                    }
                });
            }
            // color change
            if ((document.getElementById("mmcColor").checked) == true && (document.getElementById("mmcSO").checked) == false) {
                if (mmColor.length == 0) {
                    alert("ERROR.Color is empty!");
                    return;
                }
                var opid = 25;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxLineChange.php',
                    data: {
                        MBLNR: document.getElementById("mMBLNR").value,
                        MJAHR: document.getElementById("mMJAHR").value,
                        ZEILE: document.getElementById("mZEILE").value,
                        opid: opid,
                        mtid: mtid,
                        mmColor: mmColor,
                        OQTY: OQTY,
                        OSZE: OSZE,
                        OHOUR: OHOUR,
                        OFLR: OFLR,
                        OCLR: OCLR,
                        OSTY: OSTY,
                        OBUY: OBUY,
                        OSNO: OSNO,
                        OLIN: OLIN,
                        OUID: OUID,
                        ONOP: ONOP,
                        OTYP: OTYP
                    },
                    success: function(html) {
                        handleAjaxResponse(html);
                    }
                });
            }
            //size change
            if ((document.getElementById("mcsize").checked) == true && (document.getElementById("mmcSO").checked) == false && (document.getElementById("mcqty").checked) == false) {
                if (msize.length == 0) {
                    alert("ERROR.Size is empty!");
                    return;
                }
                var opid = 23;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxLineChange.php',
                    data: {
                        MBLNR: document.getElementById("mMBLNR").value,
                        MJAHR: document.getElementById("mMJAHR").value,
                        ZEILE: document.getElementById("mZEILE").value,
                        opid: opid,
                        mtid: mtid,
                        msize: msize,
                        OQTY: OQTY,
                        OSZE: OSZE,
                        OHOUR: OHOUR,
                        OCLR: OCLR,
                        OSTY: OSTY,
                        OBUY: OBUY,
                        OSNO: OSNO,
                        OLIN: OLIN,
                        OFLR: OFLR,
                        OUID: OUID,
                        ONOP: ONOP,
                        OTYP: OTYP

                    },
                    success: function(html) {
                        handleAjaxResponse(html);
                    }
                });
            }

            // qty change
            if ((document.getElementById("mcqty").checked) == true && (document.getElementById("mchour").checked) == false && (document.getElementById("mcsize").checked) == false) {
                var mqtyInt = parseInt(mqty, 10);
                if (!/^-?\d+$/.test((mqty || '').trim()) || isNaN(mqtyInt) || mqtyInt === 0) {
                    alert("Enter a non-zero whole number. Use a negative number to reduce quantity (for example, -5).");
                    return;
                }
                var opid = 22;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxLineChange.php',
                    data: {
                        MBLNR: document.getElementById("mMBLNR").value,
                        MJAHR: document.getElementById("mMJAHR").value,
                        ZEILE: document.getElementById("mZEILE").value,
                        opid: opid,
                        mtid: mtid,
                        mqty: mqty,
                        OQTY: OQTY,
                        OSZE: OSZE,
                        OHOUR: OHOUR,
                        OCLR: OCLR,
                        OSTY: OSTY,
                        OBUY: OBUY,
                        OSNO: OSNO,
                        OLIN: OLIN,
                        OFLR: OFLR,
                        OUID: OUID,
                        ONOP: ONOP,
                        OTYP: OTYP
                    },
                    success: function(html) {
                        handleAjaxResponse(html);
                    }
                });
            }

            //Hour change
            if ((document.getElementById("mchour").checked) == true && (document.getElementById("mcqty").checked) == false) {
                if (mchour.length == 0) {
                    alert("ERROR.Hour is empty!");
                    return;
                }
                var opid = 27;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxLineChange.php',
                    data: {
                        MBLNR: document.getElementById("mMBLNR").value,
                        MJAHR: document.getElementById("mMJAHR").value,
                        ZEILE: document.getElementById("mZEILE").value,
                        opid: opid,
                        mtid: mtid,
                        OQTY: OQTY,
                        OSZE: OSZE,
                        OHOUR: OHOUR,
                        mhour: mhour,
                        OCLR: OCLR,
                        OSTY: OSTY,
                        OBUY: OBUY,
                        OSNO: OSNO,
                        OLIN: OLIN,
                        OFLR: OFLR,
                        OUID: OUID,
                        ONOP: ONOP,
                        OTYP: OTYP

                    },
                    success: function(html) {
                        handleAjaxResponse(html);
                    }
                });
            }

            if ((document.getElementById("mcqty").checked) == true && (document.getElementById("mcsize").checked) == true) {
                var mqtyInt = parseInt(mqty, 10);
                if (isNaN(mqtyInt) || mqtyInt <= 0 || msize.length == 0) {
                    alert("ERROR: Quantity must be > 0 and Size must not be empty!");
                    return;
                }
                var opid = 98;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxLineChange.php',
                    data: {
                        MBLNR: document.getElementById("mMBLNR").value,
                        MJAHR: document.getElementById("mMJAHR").value,
                        ZEILE: document.getElementById("mZEILE").value,
                        opid: opid,
                        mtid: mtid,
                        mqty: mqty,
                        msize: msize,
                        mhour: mhour,
                        OQTY: OQTY,
                        OSZE: OSZE,
                        OHOUR: OHOUR,
                        OCLR: OCLR,
                        OSTY: OSTY,
                        OBUY: OBUY,
                        OSNO: OSNO,
                        OLIN: OLIN,
                        OFLR: OFLR,
                        OUID: OUID,
                        ONOP: ONOP,
                        OTYP: OTYP,
                    },
                    success: function(html) {
                        handleAjaxResponse(html);
                    }
                });
            }

            if ((document.getElementById("mcqty").checked) == true && (document.getElementById("mchour").checked) == true) {
                var mqtyInt = parseInt(mqty, 10);
                if (isNaN(mqtyInt) || mqtyInt <= 0 || mhour.length == 0) {
                    alert("ERROR: Quantity must be > 0 and Hour must not be empty!");
                    return;
                }
                var opid = 99;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxLineChange.php',
                    data: {
                        MBLNR: document.getElementById("mMBLNR").value,
                        MJAHR: document.getElementById("mMJAHR").value,
                        ZEILE: document.getElementById("mZEILE").value,
                        opid: opid,
                        mtid: mtid,
                        mqty: mqty,
                        mhour: mhour,
                        OQTY: OQTY,
                        OSZE: OSZE,
                        OHOUR: OHOUR,
                        OCLR: OCLR,
                        OSTY: OSTY,
                        OBUY: OBUY,
                        OSNO: OSNO,
                        OLIN: OLIN,
                        OFLR: OFLR,
                        OUID: OUID,
                        ONOP: ONOP,
                        OTYP: OTYP
                    },
                    success: function(html) {
                        handleAjaxResponse(html);
                    }
                });
            }


        }

        function onClear() {
            if (document.getElementById("mtype").innerText == 'LIN') {
                onGetLineIn(1);
            }
            if (document.getElementById("mtype").innerText == 'LOUT') {
                onGetLineIn(2);
            }
            $('#msg > p').html("");
            document.getElementById("mdTIDCnt").value = '';
            document.getElementById("mdIDFCC").value = '';
            document.getElementById("mlineno").value = '';
            document.getElementById("msize").value = '';
            document.getElementById("mhour").value = '';
            document.getElementById("mqty").value = '';
            document.getElementById("mmSO").value = '';
            document.getElementById("mcqty").checked = false;
            document.getElementById("mcsize").checked = false;
            document.getElementById("mchour").checked = false;
            document.getElementById("mclineno").checked = false;
            document.getElementById("mcfloor").checked = false;
            document.getElementById("mcall").checked = false;
            document.getElementById("mmcColor").checked = false;
            document.getElementById("mmcSO").checked = false;
            document.getElementById('id01').style.display = 'none';
            document.getElementById('id02').style.display = 'none';
            document.getElementById('id03').style.display = 'none';
            document.getElementById('id04').style.display = 'none';
            document.getElementById('id05').style.display = 'none';
            onChanleClear();
        }

        function onInputFilter() {
            $("#myInputChange").on("keyup", function() {
                var value = $(this).val().toLowerCase();
                $("#cinput tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            })
        };

        function onChangeChkSO() {
            var PSO = document.getElementById("mmSO").value;
            if (PSO.length == 0) {
                document.getElementById("mmSO1").value = '';
                document.getElementById("mmSO2").value = '';
                document.getElementById("mmSO3").value = '';
                document.getElementById("mmPType").value = '';
                return;
            }
            // Do not re-run lookup when user merely focuses/clicks the SO field
            // If SO equals the originally clicked row's SO (mmmSO), skip to avoid overwriting NOP/P_PRO_TYPE
            try {
                var origSO = (document.getElementById('mmmSO') ? document.getElementById('mmmSO').innerText.trim() : '');
                if (origSO && PSO.toString().trim() === origSO) {
                    return;
                }
            } catch (e) {}
            var opid = 37;
            $.ajax({
                type: 'POST',
                url: 'ajaxLineChange.php',
                data: {
                    opid: opid,
                    PSO: PSO
                },
                success: function(html) {
                    var str = html;
                    var res = str.split('|');
                    document.getElementById("mmSO1").value = res[0];
                    document.getElementById("mmSO2").value = res[1];
                    document.getElementById("mmSO3").value = res[2] ? res[2] : '';
                    (function() {
                        var rawP = res[3] ? res[3] : '';
                        var buyer = res[0] ? res[0] : '';
                        var p = rawP.toString().trim();
                        // if pipe-delimited, take last segment
                        if (p.indexOf('|') !== -1) {
                            var segs = p.split('|');
                            p = segs[segs.length - 1].trim();
                        }
                        // remove buyer suffix if present
                        if (buyer && p.toUpperCase().endsWith(buyer.toUpperCase())) {
                            p = p.substring(0, p.length - buyer.length).trim();
                        }
                        document.getElementById("mmPType").value = p;
                    })();
                    onChangeCLR(PSO, '');
                    onChangeSZE(PSO);
                    var opCategory = document.getElementById("mtype").innerText || '';
                    try {
                        loadModalSizes(
                            PSO,
                            opCategory,
                            res[0] || '',
                            res[1] || '',
                            document.getElementById("mmColor").value || '',
                            document.getElementById("mmPType").value || ''
                        );
                    } catch (e) {
                        console && console.log(e);
                    }
                }
            });


        }

        function onChangeCLR(sonum, origColor) {
            // If origColor is not provided, default to empty string
            if (typeof origColor === 'undefined') origColor = '';
            $.ajax({
                type: 'POST',
                url: 'ajaxLineChange.php',
                data: {
                    opid: 34,
                    sono: sonum,
                    origColor: origColor
                },
                success: function(html) {
                    $('#mmColor').html(html);
                }
            });
        }

        function onChangeSZE(sonum) {
            var mso = sonum;
            var opid = 32;
            $.ajax({
                type: 'POST',
                url: 'ajaxLineChange.php',
                data: {
                    opid: opid,
                    sono: mso
                },
                success: function(html) {
                    $('#msize').html(html);
                }
            });

        }

        function onChanleClear() {
            document.getElementById("msg").innerText = '';
            document.getElementById("mlineno").value = '';
            document.getElementById("mmSO").value = '';
            document.getElementById("mmSO1").value = '';
            document.getElementById("mmSO2").value = '';
            document.getElementById("mmSO3").value = '';
            document.getElementById("mmColor").value = '';
            document.getElementById("msize").value = '';
            document.getElementById("mqty").value = '';
            document.getElementById("mtyp").innerText = '';
        }

        function onTransferDate() {
            // selecte date condition not more than 2 days and not in future.
            var selectionDate = document.getElementById("mdCDate").value;
            var chunks = selectionDate.split('-');
            selectionDate = chunks[1] + '/' + chunks[2] + '/' + chunks[0];
            gvCurrDate = new Date(gvCurrDate);
            selectionDate = new Date(selectionDate);
            var diff = gvCurrDate.getTime() - selectionDate.getTime();
            diff = Math.ceil(diff / 86400000);
            if (diff > 15) {
                alert("Selected Date is over than 2 days time period.");
                return;
            } else if (diff < 0) {
                alert("Selected Date is in future.");
                return;
            }

            //ajax parameter for date change
            var selectionDate1 = document.getElementById("mdCDate").value;
            var chunks1 = selectionDate1.split('-');
            selectionDate1 = chunks1[2] + '-' + chunks1[1] + '-' + chunks1[0];
            var TID = document.getElementById("mdTID").value;
            var IDT = document.getElementById("mdIDate").value;
            var CDT = selectionDate1;
            var USR = document.getElementById("idUID").innerText;
            var opid = 40;
            $.ajax({
                type: 'POST',
                url: 'ajaxLineChange.php',
                data: {
                    opid: opid,
                    TID: TID,
                    IDT: IDT,
                    CDT: CDT,
                    USR: USR
                },
                success: function(msg) {
                    alert(msg);
                }
            });
        }

        function onChangeCountry() {
            var MDTID = document.getElementById("mdTIDCnt").value;
            var MDFCC = document.getElementById("mdIDFCC").value;
            var MDTCC = document.getElementById("sidTCC").value;
            var opid = 42;
            $.ajax({
                type: 'POST',
                url: 'ajaxLineChange.php',
                data: {
                    opid: opid,
                    MDTID: MDTID,
                    MDFCC: MDFCC,
                    MDTCC: MDTCC
                },
                success: function(msg) {
                    alert(msg);
                }
            });

        }

        function onMoveDefect() {

            var movef = document.getElementById('idOUTIDRef').innerHTML;
            movef = movef.trim();
            var movet = document.getElementById('idOUTID').innerHTML;
            movet = movet.trim();

            if (parseInt(movef) == 0) {
                alert("No reference id");
                return;
            }

            var opid = 43;
            $.ajax({
                type: 'POST',
                url: 'ajaxLineChange.php',
                data: {
                    opid: opid,
                    movef: movef,
                    movet: movet
                },
                success: function(msg) {
                    alert(msg);
                }
            });

        }

        /* hour option list */
        document.addEventListener("DOMContentLoaded", function() {
            let mhourSelect = document.getElementById("mhour");

            if (mhourSelect) { // Ensure the element exists
                for (let i = 8; i <= 23; i++) {
                    let option = document.createElement("option");
                    option.value = String(i); // Explicitly convert to string
                    option.textContent = String(i);
                    mhourSelect.appendChild(option);
                }
            }
        });
    </script>

</head>

<body class="w3-small" style="background-color: rgb(241, 241, 241);">
    <!--main body -->
    <!-- header -->
    <div class="w3-row w3-blue-grey w3-top">
        <div class="w3-col s2 w3-blue-grey w3-center w3-border-right">
            <p> Change </p>
        </div>
        <div class="w3-col s10 w3-blue-grey w3-center">
            <p>
                <span id="lineno"><?php echo $lineNo; ?></span> |
                <span id="floor"><?php echo $floor; ?></span>
            </p>
        </div>
    </div>
    <!-- header -->
    <br><br> <br><!-- double br for stop div overlapping -->

    <!-- Container Input div for dataGrid -->
    <style>
     #cinnputtbl tbody tr.rdel td{background:#ad3c57 !important;color:#ffffff !important;font-weight:bold;}
     #cinnputtbl tbody tr.rdel{cursor:not-allowed;opacity:.65;}
     /* Global modal centering and scrollable dialog so modal stays in middle on all devices
         NOTE: keep default hidden; inline `style.display='block'` will make it visible. */
     .w3-modal{position:fixed;top:0;left:0;right:0;bottom:0;display:none;align-items:center;justify-content:center;padding:20px;z-index:10000;}
    /* show at 60% width and allow height to grow with content (max 95vh) */
    .w3-modal-content{width:60vw;min-width:320px;min-height:240px;max-width:100%;max-height:95vh;overflow:auto;border-radius:6px;box-shadow:0 6px 18px rgba(0,0,0,0.25)}
    /* keep header/footer visible when scrolling content */
    .w3-modal-content > header, .w3-modal-content > footer{position:sticky;left:0;right:0;z-index:3}
    .w3-modal-content > header{top:0}
    .w3-modal-content > footer{bottom:0}

    @media (max-width:600px){
        /* make the change buttons wrap into two columns on small devices */
        #inpDiv{display:flex;flex-wrap:wrap;margin:0 -8px;}
        #inpDiv .w3-col{width:50% !important;box-sizing:border-box;padding:4px;}
        #inpDiv .w3-col input{width:100%;}
        /* slightly narrower modal on very small devices */
        .w3-modal-content{max-width:720px;padding:6px}
        /* On small devices make modal fixed, half-screen height and scrollable */
        .w3-modal-content {
            width:90vw !important;
            height:50vh !important;
            max-height:50vh !important;
            position:fixed !important;
            left:50% !important;
            top:50% !important;
            transform:translate(-50%,-50%) !important;
            overflow-y:auto !important;
            -webkit-overflow-scrolling: touch !important;
        }
    }

    /* Extra small devices: make modal slightly taller but content-driven */
    @media (max-width:420px) {
        .w3-modal-content {
            width:95vw !important;
            min-width:280px !important;
            height:auto !important;
            max-height:80vh !important;
            left:50% !important;
            top:50% !important;
            transform:translate(-50%,-50%) !important;
            overflow-y:auto !important;
            padding:8px !important;
            border-radius:6px !important;
        }
        /* reduce header/footer sticky height so content fits better */
        .w3-modal-content > header, .w3-modal-content > footer{position:sticky;z-index:3}
    }
    </style>
    <div class="w3-row-padding" id="inpDiv">
        <div class="w3-col" style="width:20%">
            <input id="idate" class="w3-input w3-border" type="date" placeholder="One" value="">
        </div>
        <div class="w3-col" style="width:20%">
            <input id="input1" class="w3-input w3-border" type="submit" value="Change Input" onclick="onClickBtn(1)"
                style="background-color: white;">
        </div>
        <div class="w3-col" style="width:20%">
            <input id="output" class="w3-input w3-border" type="button" value="Change Sewing" onclick="onClickBtn(2)"
                style="background-color: white;">
        </div>
        <div class="w3-col" style="width:20%">
            <input id="fin" class="w3-input w3-border" type="button" value="Change PAD Sewing" onclick="onClickBtn(3)"
                style="background-color: white;">
        </div>
        <div class="w3-col" style="width:20%">
            <input id="packing" class="w3-input w3-border" type="button" value="Change Packing" onclick="onClickBtn(4)"
                style="background-color: white;">
        </div>
    </div>

    <!--End-Container input div for dataGrid -->
    <br>

    <!-- Container div dataGrid for Change Input -->
    <div class="w3-row-padding" style="overflow-y:scroll;">
        <div class="w3-row">
            <input id="myInputChange" type="text" placeholder="Search..">
            <input class="w3-check" type="checkbox" id="idDefChange" disabled>
            <label class="w3-text-red" style="font-weight:bold">Defect Change</label>
            <input class="w3-check" type="checkbox" id="idCHistory">
            <label class="w3-text-red" style="font-weight:bold">Change History</label>
            <!-- Comment Rifat -->
            <input class="w3-check" type="checkbox" id="idCDoc" disabled>
            <label class="w3-text-red" style="font-weight:bold">Transfer DocumentNo</label>
            <input class="w3-check" type="checkbox" id="idCDate" disabled>
            <label class="w3-text-red" style="font-weight:bold">Date Change</label>
            <input class="w3-check" type="checkbox" id="idCCnt">
            <label class="w3-text-red" style="font-weight:bold">Country Change</label>
        </div>
        <!-- dataGrid -->
        <table class="w3-table-all  w3-striped w3-hoverable" id="cinnputtbl">
            <thead>
                <tr class="w3-light-grey">
                    <th>TID</th>
                    <th>SO</th>
                    <th>Buyer</th>
                    <th>Style</th>
                    <th>Color</th>
                    <th>Product Type</th>
                    <th>Size</th>
                    <th>Qty(PC)</th>
                    <th>Type</th>
                    <th>NOP</th>
                    <th>Qty(Part)</th>
                    <th>Selected Time</th>
                    <th>Document No</th>
                    <th>Year</th>
                    <th>Item No</th>
                    <th>WIP(pc)</th>
<th>Change-REFID</th>
                <th>User ID</th>
                <th>Entry Time</th>
                <!-- <th>Country</th> -->
                </tr>
            </thead>
            <tbody id="cinput">
            </tbody>
        </table>
        <!--End-dataGrid -->
    </div>
    <!--End-Container div dataGrid for Change Input  -->
    <br> <br><br>

    <!--footer -->
    <div class="w3-row w3-container w3-bottom w3-blue-grey">
        <a href="initialPage.php">
            <div class="w3-col s3 w3-blue-grey w3-center w3-border-right w3-hover-dark-grey" style="cursor: pointer">
                <p>
                    < BACK </p>
            </div>
        </a>
        <div class="w3-col s6 w3-blue-grey w3-center w3-border-right">
            <p id="idUID"> <?php echo $_SESSION['username']; ?> </p>
        </div>
        <div class="w3-col s3 w3-blue-grey w3-center ">
            <p> <?Php echo date('d-m-Y'); ?> </p>
        </div>
    </div>
    <!--End-footer -->

    <!--double box click modal  -->
    <div id="id01" class="w3-modal">
        <div class="w3-modal-content">
            <header class="w3-container w3-teal">
                <div class="w3-container">
                    <div class="w3-col s2 ">
                        <p id="mso"></p>
                    </div>
                    <div class="w3-col s4 ">
                        <p id="mbuyer"></p>
                    </div>
                    <div class="w3-col s3 ">
                        <p id="mstyle"></p>
                    </div>
                    <div class="w3-col s2 ">
                        <p id="mcolor"></p>
                    </div>
                    <div class="w3-col s1 ">
                        <span onclick="onClear()" class="w3-button w3-display-topright">&times;</span>
                    </div>
                </div>
            </header>
            <div class="w3-container w3-text-green">
                <p id="msg"></p>
                <table class="w3-table-all  w3-striped w3-hoverable">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Original</th>
                            <th>Change</th>
                            <th><input id="mcall" class="w3-check" type="checkbox" onclick="onChangeAll(this.value)">
                            </th>
                        <tr>
                    </thead>
                    <tbody>

                        <!-- Line No Row -->
                        <tr id="lineRow">
                            <td> Line No </td>
                            <td id="mmlineno"></td>
                            <td>
                                <select id="mlineno" class="w3-select" name="option"></select>
                            </td>
                            <td>
                                <input id="mclineno" class="w3-check" type="checkbox">
                            </td>
                        </tr>

                        <!-- Floor Row (Initially Hidden) -->
                        <tr id="floorRow" style="display: none;">
                            <td> Floor </td>
                            <td id="mmfloor"></td>
                            <td>
                                <select id="mfloor" class="w3-select" name="option"></select>
                            </td>
                            <td>
                                <input id="mcfloor" class="w3-check" type="checkbox">
                            </td>
                        </tr>

                        <tr>
                            <td> SO </td>
                            <td id="mmmSO"></td>
                            <td><span><input id="mmSO" class="w3-input w3-border" type="text"
                                        onclick="onChangeChkSO()"></span>
                                <span><label for="mmSO1">Buyer</label><input id="mmSO1" value=''
                                        class="w3-input w3-border" type="text" style="width: 30%;" disabled></span>
                                <span><label for="mmSO2">Style</label><input id="mmSO2" value=''
                                        class="w3-input w3-border" type="text" disabled></span>
                                <span><label for="mmSO3">NOP</label><input id="mmSO3" value=''
                                        class="w3-input w3-border" type="text" disabled></span>
                                <span><label for="mmPType">Product Type</label><input id="mmPType" value=''
                                        class="w3-input w3-border" type="text" disabled></span>
                            </td>
                            <td><span><input id="mmcSO" class="w3-check" type="checkbox"></span>
                            </td>
                        </tr>

                        <tr>
                            <td> Color </td>
                            <td id="mmmColor"></td>
                            <td><select id="mmColor" class="w3-select" name="option"></select></td>
                            <td><input id="mmcColor" class="w3-check" type="checkbox"></td>
                        </tr>

                        <!-- Size and Qty - show compact inline editor in these cells -->
                        <!-- keep hidden select for compatibility if other code reads it -->
                        <tr style="display: none;">
                            <td> Size </td>
                            <td id="mmsize"></td>
                            <td><select id="msize" class="w3-select" name="option" style="display:none"></select></td>
                            <td><input id="mcsize" class="w3-check" type="checkbox" style="display:none"></td>
                        </tr>
                        <tr style="display: none;">
                            <td> Qty </td>
                            <td id="mmqty"></td>
                            <td><input id="mqty" class="w3-input w3-border" style="display:none"></td>
                            <td><input id="mcqty" class="w3-check" type="checkbox" style="display:none"></td>
                        </tr>

                        <tr style="display: none;">
                            <td> Hour </td>
                            <td id="mmhour"></td>
                            <td><select id="mhour" class="w3-select" name="option"> </select></td>
                            <td><input id="mchour" class="w3-check" type="checkbox"></td>
                        </tr>

                    </tbody>
                </table>
            </div>
            <div class="w3-container w3-text-green">
                <p style="font-weight:bold;">Sizes (select rows and enter Change qty)</p>
                <table class="w3-table-all w3-striped w3-hoverable">
                    <thead>
                        <tr>
                            <th>Size</th>
                            <th>WIP</th>
                            <th>PANEL</th>
                            <th>Change/ Transfer QTY</th>
                            <th><input id="modalSelectAllHeader" class="w3-check" type="checkbox"></th>
                        </tr>
                    </thead>
                    <tbody id="modalSizeBody">
                    </tbody>
                </table>
            </div>
            <br>
            <footer class="w3-container w3-teal">
                <div class="w3-container w3-text-green">
                    <div class="w3-col s7 w3-padding-small">
                        <input type="button" class="w3-button w3-green" value="UPDATE" onclick="onUpdatee()">
                        <input type="button" class="w3-button w3-red" value="CANCEL" onclick="onClear()">
                    </div>
                    <div class="w3-col s1 w3-padding-small" style="margin-right:6px;">
                        <span id="mtid" class="w3-text-white"></span>
                    </div>
                    <div class="w3-col s1 w3-padding-small" style="margin-left:6px;">
                        <span id="mtype" class="w3-text-white"></span>
                    </div>
                    <div class="w3-col s1 w3-padding-small" style="margin-left:3px;">
                        <span id="mwip" class="w3-text-white"></span>
                    </div>
                    <div class="w3-col s1 w3-padding-small" style="margin-left:3px;">
                        <span id="mnop" class="w3-text-white"></span>
                    </div>
                    <div class="w3-col s1 w3-padding-small">
                        <span id="mtyp" class="w3-text-white"></span>
                    </div>
                    <input type="hidden" id="mMBLNR" value="">
                    <input type="hidden" id="mMJAHR" value="">
                    <input type="hidden" id="mZEILE" value="">
                </div>
            </footer>
        </div>
    </div>
    <!--End-double click modal -->

    <!--double click modal -->
    <div id="id02" class="w3-modal">
        <div class="w3-modal-content">
            <header class="w3-container">
                <div class="w3-container">
                    <div class="w3-col s11 ">
                        <p></p>
                        <p>
                            <span style="font-weight: bold;">Defect count details</span>
                            <span id="idOUTID"></span>
                            <span id="idOUTIDRef"></span>

                        </p>
                    </div>
                    <div class="w3-col s1 ">
                        <span onclick="onClear()" class="w3-button w3-display-topright w3-red">&times;</span>
                    </div>
                </div>
            </header>
            <!-- dataGrid -->
            <table class="w3-table-all  w3-striped w3-hoverable" id="cdeftbl">
                <thead>
                    <tr class="w3-teal">
                        <th style="display: none;">TID</th>
                        <th style="display: none;">ID</th>
                        <th>NAME</th>
                        <th>DEFECT COUNT</th>
                        <th style="display: none;">OUTID</th>
                    </tr>
                </thead>
                <tbody id="cdefbody" class="w3-light-grey">
                </tbody>
                <tfoot>
                    <tr class="w3-teal">
                        <td style="display: none;">TID</td>
                        <td style="display: none;">ID</td>
                        <td>TOTAL</td>
                        <td id="idDefCount"></td>
                        <td style="display: none;">OUTID</td>
                    </tr>
                    <tr class="w3-teal">
                        <td><input type="button" class="w3-button w3-green" value="MOVE DEFECTS"
                                onclick="onMoveDefect()"></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
            <!--End-dataGrid -->
        </div>
    </div>
    <!--End-double click modal -->

    <!--double click modal -->
    <div id="id03" class="w3-modal">
        <div class="w3-modal-content">
            <div class="w3-container">
                <div class="w3-col s11 ">
                    <p>DocumentNo transfer to new line.</p>
                </div>
                <div class="w3-col s1 ">
                    <span onclick="onClear()" class="w3-button w3-display-topright w3-red">&times;</span>
                </div>
            </div>
            <div class="w3-container w3-teal">
                <br>
                <input id="mdDocNo" class="w3-input" type="text" disabled>
                <input id="mdDocNoYear" class="w3-input" type="text" disabled>
                <select id="mdlineno" class="w3-select" name="option"></select><br><br>
                <div id="mdMsg" class="w3-panel w3-green w3-text-white" style="display:none; padding:8px; margin-bottom:8px; position:relative; z-index:20000;"></div>
                <input type="button" class="w3-button w3-green" value="Transfer" onclick="onTransfer()"><br><br>
            </div>
        </div>
    </div>

    <!--double click modal -->
    <div id="id04" class="w3-modal">
        <div class="w3-modal-content">
            <div class="w3-container">
                <div class="w3-col s11 ">
                    <p>DateChange.</p>
                </div>
                <div class="w3-col s1 ">
                    <span onclick="onClear()" class="w3-button w3-display-topright w3-red">&times;</span>
                </div>
            </div>
            <div class="w3-container w3-teal">
                <br>
                <div id="mdInfo"></div>
                <input id="mdTID" class="w3-input" type="hidden">
                <input id="mdIDate" class="w3-input" type="hidden">
                <input id="mdCDate" class="w3-input w3-border" type="date" placeholder="One" value=""><br><br>
                <input id="mdActionBtn" type="button" class="w3-button w3-green" value="Transfer" onclick="onTransferDate()">
                <input id="mdCancelBtn" type="button" class="w3-button w3-red" value="Cancel" onclick="onModalCancel()"><br><br>
            </div>
        </div>
    </div>

    <!--double click modal for country change-->
    <div id="id05" class="w3-modal">
        <div class="w3-modal-content">
            <div class="w3-container">
                <div class="w3-col s11 ">
                    <p>Country Change.</p>
                </div>
                <div class="w3-col s1 ">
                    <span onclick="onClear()" class="w3-button w3-display-topright w3-red">&times;</span>
                </div>
            </div>
            <div class="w3-container w3-teal">
                <br>
                <input id="mdTIDCnt" class="w3-input" type="text" disabled>
                <input id="mdIDFCC" class="w3-input" type="text" disabled>
                <select name="option" id="sidTCC" class="w3-select">
                </select>
                <input type="button" class="w3-button w3-green" value="Country Transfer"
                    onclick="onChangeCountry()"><br><br>
            </div>
        </div>
    </div>

</body>
<!--End-main body -->

<script>
    function loadModalSizes(sono, opCategory, buyer, style, color, ppro) {
        if (!sono) return;

        $.ajax({
            type: 'POST',
            url: 'ajaxLineChange.php',
            data: {
                opid: 60,
                sono: sono,
                mode: opCategory || '',
                buyer: buyer || '',
                style: style || '',
                color: color || '',
                ppro: ppro || ''
            },
            success: function(html) {
                $('#modalSizeBody').html(html);
                // attach handlers for totals and select-all; WIP values come directly from server (ajaxLineAdjust logic)
                $('#modalSizeBody').find('.change-input, .row-select').off('input change').on('input change', function() {
                    // sanitize change-input to allow only positive integers (no minus, no decimals)
                    if ($(this).hasClass('change-input')) {
                        var $tr = $(this).closest('tr');
                        var raw = ($(this).val() || '').toString();
                        // strip non-digits
                        var sanitized = raw.replace(/[^0-9]/g, '');
                        if (sanitized !== raw) $(this).val(sanitized);
                        var val = sanitized === '' ? 0 : parseInt(sanitized, 10);
                        $tr.find('.row-select').prop('checked', val > 0);
                    }
                    // If any row is selected for change, mark the top-level qty-change flag
                    try {
                        var anyChecked = $('#modalSizeBody .row-select:checked').length > 0;
                        document.getElementById('mcqty').checked = anyChecked;
                    } catch (e) {}
                    recalcBothTotals();
                });
                $('#modalSelectAll, #modalSelectAllHeader').off('change').on('change', function() {
                    $('#modalSizeBody .row-select').prop('checked', this.checked);
                    recalcBothTotals();
                });
                recalcBothTotals();
            }
        });
    }

    function recalcBothTotals() {
        var totalWip = 0;
        var totalPanel = 0;
        var totalChange = 0;

        $('#modalSizeBody tr').has('.change-input').each(function() {
            var $tr = $(this);
            var wip = parseFloat($tr.data('wip')) || parseFloat($tr.find('td').eq(1).text()) || 0; // ?? ???? = WIP
            var panel = parseFloat($tr.find('td').eq(2).text()) || 0;
            var change = parseFloat($tr.find('.change-input').val()) || 0;

            totalWip += wip;
            totalPanel += panel;
            totalChange += change;
        });

        var $footer = $('#modalSizeBody tr.w3-teal').first();
        if ($footer.length) {
            $footer.find('td').eq(1).text(totalWip);
            $footer.find('td').eq(2).text(totalPanel);
            // update numeric total in dedicated span
            $('#modalTotalChangeNum').text(totalChange);
            // show computed total per NOP (operators) if available
            var nopEl = document.getElementById('mnop');
            var nop = 1;
            try { nop = parseInt((nopEl && nopEl.innerText) || nopEl.value || 1, 10) || 1; } catch (e) { nop = 1; }
            var perTotal = totalChange * nop;
            if (totalChange > 0) {
                $('#modalTotalPerPerson').text('Wip: ' + perTotal);
            } else {
                $('#modalTotalPerPerson').text('');
            }
        }
    }

    function makeModalDraggable(modalId) {
        var modal = document.querySelector(modalId);
        if (!modal) return;
        var dialog = modal.querySelector('.w3-modal-content');
        if (!dialog) return;
        dialog.style.resize = 'none';
        // make modal content scrollable and height-limited
        dialog.style.maxHeight = '90vh';
        dialog.style.overflowY = 'auto';
        dialog.style.WebkitOverflowScrolling = 'touch';

        var isDown = false,
            offsetX = 0,
            offsetY = 0,
            startX = 0,
            startY = 0;

        function isInteractive(el) {
            if (!el) return false;
            var tag = el.tagName ? el.tagName.toLowerCase() : '';
            if (tag === 'input' || tag === 'textarea' || tag === 'select' || tag === 'button' || tag === 'a') return true;
            if (el.isContentEditable) return true;
            return false;
        }

        dialog.addEventListener('mousedown', function(e) {
            if (isInteractive(e.target) || e.target.closest('.w3-select') || e.target.closest('.w3-input')) return;
            isDown = true;
            var rect = dialog.getBoundingClientRect();
            // clear transform and pin dialog to fixed pixel coords so dragging behaves predictably
            dialog.style.transform = '';
            dialog.style.position = 'fixed';
            dialog.style.left = rect.left + 'px';
            dialog.style.top = rect.top + 'px';
            offsetX = e.clientX - rect.left;
            offsetY = e.clientY - rect.top;
            document.body.style.userSelect = 'none';
            dialog.style.zIndex = 10000;
        });

        // Touch support: allow native vertical scrolling when user swipes inside dialog content
        dialog.addEventListener('touchstart', function(e) {
            try {
                var t = e.target;
                if (isInteractive(t) || t.closest('.w3-select') || t.closest('.w3-input')) return;
                isDown = true;
                var rect = dialog.getBoundingClientRect();
                // clear transform and pin to fixed coords
                dialog.style.transform = '';
                dialog.style.position = 'fixed';
                dialog.style.left = rect.left + 'px';
                dialog.style.top = rect.top + 'px';
                startX = e.touches[0].clientX - rect.left;
                startY = e.touches[0].clientY - rect.top;
                dialog.style.zIndex = 10000;
                e.preventDefault();
            } catch (err) {}
        }, {passive:false});

        dialog.addEventListener('touchmove', function(e) {
            if (!isDown) return; // if not dragging, allow native scroll
            try {
                var touch = e.touches[0];
                var left = touch.clientX - startX;
                var top = touch.clientY - startY;
                // Constrain within viewport
                left = Math.max(0, Math.min(left, window.innerWidth - dialog.offsetWidth));
                top = Math.max(0, Math.min(top, window.innerHeight - dialog.offsetHeight));
                dialog.style.left = left + 'px';
                dialog.style.top = top + 'px';
                e.preventDefault();
            } catch (err) {}
        }, {passive:false});

        dialog.addEventListener('touchend', function() {
            isDown = false;
            dialog.style.zIndex = '';
        });

        var dirs = ['n', 'e', 's', 'w', 'ne', 'nw', 'se', 'sw'];
        dirs.forEach(function(dir) {
            var r = document.createElement('div');
            r.className = 'modal-resizer modal-resizer-' + dir;
            // basic styles
            r.style.position = 'absolute';
            r.style.width = (dir.length === 1 ? '100%' : '12px');
            r.style.height = (dir.length === 1 ? '12px' : '100%');
            r.style.background = 'transparent';
            r.style.zIndex = 10001;
            // position
            if (dir.indexOf('n') !== -1) r.style.top = '0px';
            if (dir.indexOf('s') !== -1) r.style.bottom = '0px';
            if (dir.indexOf('w') !== -1) r.style.left = '0px';
            if (dir.indexOf('e') !== -1) r.style.right = '0px';
            // cursor
            var cursor = dir + '-resize';
            r.style.cursor = cursor;
            // adjust center edges to be thin bars
            if (dir === 'n' || dir === 's') {
                r.style.left = '0';
                r.style.right = '0';
                r.style.height = '8px';
            }
            if (dir === 'e' || dir === 'w') {
                r.style.top = '0';
                r.style.bottom = '0';
                r.style.width = '8px';
            }
            dialog.appendChild(r);

            // resize handlers
            r.addEventListener('mousedown', function(evt) {
                evt.stopPropagation();
                var startX = evt.clientX,
                    startY = evt.clientY;
                var rect = dialog.getBoundingClientRect();
                var startW = rect.width,
                    startH = rect.height,
                    startL = rect.left,
                    startT = rect.top;
                document.body.style.userSelect = 'none';

                function onMove(me) {
                    var dx = me.clientX - startX;
                    var dy = me.clientY - startY;
                    var newW = startW,
                        newH = startH,
                        newL = startL,
                        newT = startT;
                    var minW = 300,
                        minH = 200;
                    if (dir.indexOf('e') !== -1) newW = Math.max(minW, startW + dx);
                    if (dir.indexOf('s') !== -1) newH = Math.max(minH, startH + dy);
                    if (dir.indexOf('w') !== -1) {
                        newW = Math.max(minW, startW - dx);
                        newL = startL + dx;
                    }
                    if (dir.indexOf('n') !== -1) {
                        newH = Math.max(minH, startH - dy);
                        newT = startT + dy;
                    }
                    // bounds
                    if (newL < 0) {
                        newW += newL;
                        newL = 0;
                    }
                    if (newT < 0) {
                        newH += newT;
                        newT = 0;
                    }
                    if (newL + newW > window.innerWidth) newW = window.innerWidth - newL;
                    if (newT + newH > window.innerHeight) newH = window.innerHeight - newT;
                    dialog.style.width = newW + 'px';
                    dialog.style.height = newH + 'px';
                    dialog.style.left = newL + 'px';
                    dialog.style.top = newT + 'px';
                }

                function onUp() {
                    document.removeEventListener('mousemove', onMove);
                    document.removeEventListener('mouseup', onUp);
                    document.body.style.userSelect = 'auto';
                }
                document.addEventListener('mousemove', onMove);
                document.addEventListener('mouseup', onUp);
            });
        });

        // Center the modal initially so it appears in the middle before the user drags it.
        try { centerModal(modalId); } catch (e) {}

        document.addEventListener('mousemove', function(e) {
            if (!isDown) return;
            var left = e.clientX - offsetX;
            var top = e.clientY - offsetY;
            var maxLeft = window.innerWidth - dialog.offsetWidth;
            var maxTop = window.innerHeight - dialog.offsetHeight;
            if (left < 0) left = 0;
            if (top < 0) top = 0;
            if (left > maxLeft) left = maxLeft;
            if (top > maxTop) top = maxTop;
            dialog.style.left = left + 'px';
            dialog.style.top = top + 'px';
        });

        document.addEventListener('mouseup', function() {
            isDown = false;
            document.body.style.userSelect = 'auto';
            dialog.style.zIndex = '';
        });
    }

    function onModalCancel() {
        try {
            // set modal container background to red
            var modalContent = document.querySelector('#id04 .w3-modal-content');
            if (modalContent) {
                modalContent.style.backgroundColor = '#c0392b';
                modalContent.style.color = '#fff';
                // also style inner containers
                var inner = modalContent.querySelectorAll('.w3-container');
                inner.forEach(function(n) { n.style.backgroundColor = '#c0392b'; n.style.color = '#fff'; });
            }
        } catch (e) {}
        // hide modal after short delay so red is visible briefly
        try { setTimeout(function() { document.getElementById('id04').style.display = 'none'; }, 250); } catch (e) {}
    }

    function resetId04Style() {
        try {
            var modalContent = document.querySelector('#id04 .w3-modal-content');
            if (modalContent) {
                modalContent.style.backgroundColor = '';
                modalContent.style.color = '';
                var inner = modalContent.querySelectorAll('.w3-container');
                inner.forEach(function(n) { n.style.backgroundColor = ''; n.style.color = ''; });
            }
        } catch (e) {}
    }

    document.addEventListener('DOMContentLoaded', function() {
        // On small screens, keep modals fixed at 50% height and non-moveable.
        if (window.innerWidth >= 600) {
            makeModalDraggable('#id04');
            makeModalDraggable('#id01');
        } else {
            // ensure modals are centered, fixed and scrollable
            centerModal('#id04');
            centerModal('#id01');
            var dialogs = document.querySelectorAll('.w3-modal-content');
            dialogs.forEach(function(dialog) {
                dialog.style.position = 'fixed';
                dialog.style.left = '50%';
                dialog.style.top = '50%';
                dialog.style.transform = 'translate(-50%,-50%)';
                dialog.style.width = dialog.style.width || '90vw';
                dialog.style.height = '50vh';
                dialog.style.maxHeight = '50vh';
                dialog.style.overflowY = 'auto';
                dialog.style.WebkitOverflowScrolling = 'touch';
            });
        }
        // Re-evaluate on resize: enable/disable draggable accordingly
        window.addEventListener('resize', function() {
            // if we cross the threshold, reload handlers
            try {
                if (window.innerWidth >= 600) {
                    makeModalDraggable('#id04');
                    makeModalDraggable('#id01');
                } else {
                    // remove inline draggable styles by re-centering
                    centerModal('#id04');
                    centerModal('#id01');
                }
            } catch (e) {}
        });
    });

    // Center a modal in the viewport
    function centerModal(modalSelector) {
        var modal = document.querySelector(modalSelector);
        if (!modal) return;
        var dialog = modal.querySelector('.w3-modal-content');
        if (!dialog) return;
        // center using fixed positioning + transform so dialog stays in middle
        dialog.style.position = 'fixed';
        dialog.style.left = '50%';
        dialog.style.top = '50%';
        dialog.style.transform = 'translate(-50%, -50%)';
        // ensure height-limit and scrolling are applied
        dialog.style.maxHeight = dialog.style.maxHeight || '90vh';
        dialog.style.overflowY = dialog.style.overflowY || 'auto';
    }

    // Global handler: sanitize inputs, auto-check row when change-input is > 0 and recalc totals
    $(document).on('input change', '#modalSizeBody .change-input, #modalSizeBody .row-select', function() {
        if ($(this).hasClass('change-input')) {
            var $tr = $(this).closest('tr');
            var raw = ($(this).val() || '').toString();
            var sanitized = raw.replace(/[^0-9]/g, '');
            if (sanitized !== raw) $(this).val(sanitized);
            var val = sanitized === '' ? 0 : parseInt(sanitized, 10);
            $tr.find('.row-select').prop('checked', val > 0);
        }
        try {
            var anyChecked = $('#modalSizeBody .row-select:checked').length > 0;
            document.getElementById('mcqty').checked = anyChecked;
        } catch (e) {}
        recalcBothTotals();
    });
</script>

</html>