<?php
session_start();
include 'config.php';
?>
<!DOCTYPE html>
<html>
<link rel="stylesheet" type="text/css" href="css/w3.css">
</link>
<link rel="stylesheet" type="text/css" href="css/mycss.css">
</link>

<head>
    <title> Details Report </title>
    <meta charset="UTF-8">
    <script src="jquery.min.js"></script>
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <script type="text/javascript">
        // small debounce helper to reduce frequent handlers
        function debounce(fn, wait) {
            var t;
            return function() {
                var ctx = this,
                    args = arguments;
                clearTimeout(t);
                t = setTimeout(function() {
                    fn.apply(ctx, args);
                }, wait);
            };
        }

        $(document).ready(function() {
            onInputFilter();
            $("#optLine").change(function() {
                onClear();
            });
            $("#optSO").change(function() {
                document.getElementById("tblInputBody").innerHTML = "";
                document.getElementById("tblOutputBody").innerHTML = "";
                document.getElementById("tblPadOutputBody").innerHTML = "";
                onLoadLinenoDropdown();
            });
            $("#optLineNoFilter").change(function() {
                onLoadDateDropdown();
            });
            $("#tblColorWise tbody").click(function(e) {
                $(this).toggleClass("highlighted");
                var opid = 3;
                var $tr = $(e.target).closest('tr'),
                    rowId = ($tr).attr("id"); // Here you can capture the row id of clicked cell.
                var Row = document.getElementById(rowId);
                var Cells = Row.getElementsByTagName("td");
                var LINENO = Cells[0].innerText;
                var SONO = Cells[1].innerText;
                var BUYER = Cells[2].innerText;
                var STYLE = Cells[3].innerText;
                var COLOR = Cells[4].innerText;
                var P_PRO_TYPE = Cells[5].innerText;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxViewQtyCheck.php',
                    data: {
                        opid: opid,
                        LINENO: LINENO,
                        SONO: SONO,
                        BUYER: BUYER,
                        STYLE: STYLE,
                        COLOR: COLOR,
                        P_PRO_TYPE: P_PRO_TYPE
                    },
                    success: function(html) {
                        $('#tblSizeModalBody').html(html);
                    }
                });
                document.getElementById('id01').style.display = 'block';
            });

            // trigger server search on Enter for packing and PAD search inputs
            $(document).on('keypress', '#myInputPacking', function(e) {
                if (e.which == 13) {
                    e.preventDefault();
                    onPackingSearch();
                }
            });
            $(document).on('keypress', '#searchPADSO', function(e) {
                if (e.which == 13) {
                    e.preventDefault();
                    onPADSearch();
                }
            });
        });

        function onInputFilter() {

            $("#myInputSewingInput").on("input", function() {
                var val = $(this).val().trim();
                var searchDigits = (val || '').toString().replace(/\D/g, '');
                $("#tblSewingInputReportBody tr").each(function() {
                    var so = $(this).find('td').eq(2).text().trim();
                    var soDigits = (so || '').replace(/\D/g, '');
                    if (searchDigits === "" || so === val || (soDigits !== '' && soDigits.indexOf(searchDigits) !== -1)) {
                        $(this).show();
                    } else {
                        $(this).hide();
                    }
                });
                computeAndInsertFloorTotalsFor('tblSewingInputReportBody');
                recalcSewingInputGrandTotals();
            });

            // Do NOT auto-search for Sewing "All details"; only clear table when input is empty
            $("#myInput").on("input", function() {
                var value = $(this).val().trim();
                if (value === '') {
                    // clear table until user triggers search
                    $('#tblLineWiseBody').html('');
                    updateSewingAllDetailsTotals(); // clear totals as well
                }
            });

            // Trigger search only when user clicks the Search button
            $("#btnSearchLine").on("click", function() {
                var value = $('#myInput').val().trim();
                if (value !== '') {
                    // reset paging and load first page
                    lineWisePage = 1;
                    loadLineWise(value, true);
                } else {
                    // focus input if empty
                    $('#myInput').focus();
                }
            });
            // color filter binding removed here to avoid duplicate handlers;
            // a debounced input binding is attached in onLoadDisplay()
            $("#myInputCMonth").on("keyup", function() {
                var value = $(this).val().toLowerCase();
                $("#tblCMonthWiseBody tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });
            $("#myInputCMonthFin").on("keyup", function() {
                var value = $(this).val().toLowerCase();
                $("#tblCMonthWiseBodyFin tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });
            $("#myInputPacking").on("keyup", function() {
                var raw = $(this).val() || '';
                var value = raw.toLowerCase();
                var searchDigits = raw.replace(/\D/g, '');
                $("#tblPackingReportBody tr").each(function() {
                    if (this.classList && this.classList.contains('floor-total-row')) return; // skip subtotal rows
                    var rowText = $(this).text().toLowerCase();
                    var so = $(this).find('td').eq(2).text() || '';
                    var soDigits = so.replace(/\D/g, '');
                    var matched = false;
                    if (value === '' || rowText.indexOf(value) > -1) matched = true;
                    if (!matched && searchDigits !== '' && soDigits.indexOf(searchDigits) !== -1) matched = true;
                    $(this).toggle(matched);
                });
                computeAndInsertFloorTotals();
                onTotalWIPModal();
            });

            // Sewing PAD: filter by exact SONUM as user types (instant filter)
            $("#myInputSewing").on("input", function() {
                var val = $(this).val().trim();
                var searchDigits = (val || '').toString().replace(/\D/g, '');
                $("#tblSewingReportBody tr").each(function() {
                    var so = $(this).find('td').eq(2).text().trim();
                    var soDigits = (so || '').replace(/\D/g, '');
                    if (searchDigits === "" || so === val || (soDigits !== '' && soDigits.indexOf(searchDigits) !== -1)) {
                        $(this).show();
                    } else {
                        $(this).hide();
                    }
                });
                computeAndInsertFloorTotalsFor('tblSewingReportBody');
                recalcSewingGrandTotals();
            });

        };

        function onZero(val) {
            $filterValue = "0.00";
            if (val == 1) {
                $('#myInpChk').change(function() {
                    applyZeroBalanceFilterForSewing();
                });
                // apply initially after page load if needed (will be called after data loads)
            } else if (val == 2) {
                // Keep color-wise rows visible including zero balances regardless of checkbox
                $('#myInpChkColor').change(function() {
                    $("#tblColorWise tbody tr").show();
                    calculateTotals();
                });

            }
        };

        // Apply zero balance filter for Sewing All Details table
        function applyZeroBalanceFilterForSewing() {
            // Always show all rows including those with Sew Balance = 0.
            $("#tblLineWiseBody tr").each(function() {
                $(this).show();
            });
            updateSewingAllDetailsTotals();
        }

        // Update Grand Total row for Sewing All Details table
        function updateSewingAllDetailsTotals() {
            var sumInput = 0,
                sumSewQC = 0,
                sumSewRej = 0,
                sumSewBal = 0,
                sumPadQC = 0,
                sumPadRej = 0,
                sumPadBal = 0;
            $("#tblLineWiseBody tr").each(function() {
                if ($(this).is(':hidden')) return;
                sumInput += parseFloat($(this).find('td').eq(7).text()) || 0;
                sumSewQC += parseFloat($(this).find('td').eq(8).text()) || 0;
                sumSewRej += parseFloat($(this).find('td').eq(9).text()) || 0;
                sumSewBal += parseFloat($(this).find('td').eq(10).text()) || 0;
                sumPadQC += parseFloat($(this).find('td').eq(11).text()) || 0;
                sumPadRej += parseFloat($(this).find('td').eq(12).text()) || 0;
                sumPadBal += parseFloat($(this).find('td').eq(13).text()) || 0;
            });
            // write totals
            $('#grandInputQty').text(Math.round(sumInput));
            $('#grandSewQCPass').text(Math.round(sumSewQC));
            $('#grandSewRejQty').text(Math.round(sumSewRej));
            $('#grandSewBalanceQty').text(Math.round(sumSewBal));
            $('#grandPadQCPass').text(Math.round(sumPadQC));
            $('#grandPadRejQty').text(Math.round(sumPadRej));
            $('#grandPadBalanceQty').text(Math.round(sumPadBal));

            // Copy background-color and color from the corresponding header (or first visible body cell)
            // Mapping: footer td id -> column index in the table (0-based for th/td list)
            var mappings = [{
                    id: '#grandInputQty',
                    idx: 7
                },
                {
                    id: '#grandSewQCPass',
                    idx: 8
                },
                {
                    id: '#grandSewRejQty',
                    idx: 9
                },
                {
                    id: '#grandSewBalanceQty',
                    idx: 10
                },
                {
                    id: '#grandPadQCPass',
                    idx: 11
                },
                {
                    id: '#grandPadRejQty',
                    idx: 12
                },
                {
                    id: '#grandPadBalanceQty',
                    idx: 13
                }
            ];

            mappings.forEach(function(m) {
                var $footerCell = $(m.id);
                // prefer header cell style
                var $header = $('#tblLineWise thead tr').first().find('th').eq(m.idx);
                var bg = $header.css('background-color');
                var fg = $header.css('color');
                // if header has no bg, try first visible body cell
                if (!bg || bg === 'rgba(0, 0, 0, 0)' || bg === 'transparent' || bg === 'rgb(255, 255, 255)') {
                    var $bodyCell = $('#tblLineWiseBody tr:visible').first().find('td').eq(m.idx);
                    if ($bodyCell.length) {
                        bg = $bodyCell.css('background-color');
                        fg = $bodyCell.css('color');
                    }
                }
                // apply if we found a meaningful color
                if (bg && bg !== 'rgba(0, 0, 0, 0)' && bg !== 'transparent') {
                    $footerCell.css('background-color', bg);
                    if (fg) $footerCell.css('color', fg);
                } else {
                    // fallback: keep default light grey row background
                    $footerCell.css('background-color', '');
                    $footerCell.css('color', '');
                }
            });
        }

        var lineWisePage = 1;
        var lineWiseLimit = 200;

        function onLoadDisplay() {
            // Do NOT load Sewing: All details on page load. It will load only after user searches.

            var opid = 2;
            $.ajax({
                type: 'POST',
                url: 'ajaxViewQtyCheck.php',
                data: {
                    opid: opid
                },
                success: function(html) {
                    $('#tblColorWiseBody').html(html);
                    // format numeric columns to nearest integer for display
                    formatTableIntegers('tblColorWise');
                    calculateTotals(); // Call the function to calculate totals after loading the data
                }
            });

            onGetLine();
            onCMonth();
            onCMonthFin();
            onGetFLOOR();
            onLoadDate();
            setDefaultReportDates();
            onGetLINEE();
            // use debounced filter to avoid frequent DOM operations on large tables
            $('#myInputColor').on('input', debounce(filterTable, 250));
            $('#myInputSO').on('input', function() {
                filterSO();
            });

            // keep initial document title/header as DetailsReport; update only on visible tab click
            try {
                document.title = 'DetailsReport';
                var hdr0 = document.getElementById('STYLE');
                if (hdr0) hdr0.innerText = 'DetailsReport';
            } catch (e) {}
        }

        // Load Sewing: All details rows on demand (after user starts a search)
        function loadLineWise(searchVal, reset) {
            var opid = 1;
            // show spinner and disable search to prevent repeated clicks
            try {
                $('#btnSearchLine').prop('disabled', true);
                $('#searchSpinner').show();
            } catch (e) {}
            // if reset flag, reset page to 1
            if (reset) lineWisePage = 1;

            $.ajax({
                type: 'POST',
                url: 'ajaxViewQtyCheck.php',
                data: {
                    opid: opid,
                    search: searchVal,
                    page: lineWisePage,
                    limit: lineWiseLimit
                },
                timeout: 60000, // 60s timeout to avoid indefinite hanging
                success: function(html) {
                    // determine number of returned rows quickly
                    var $wrap = $('<tr></tr>').html(html);
                    var returned = $wrap.find('tr').length;

                    if (reset) {
                        $('#tblLineWiseBody').html(html);
                    } else {
                        // append rows
                        $('#tblLineWiseBody').append(html);
                    }

                    // ensure numeric columns show rounded integers
                    formatTableIntegers('tblLineWise');

                    // apply zero balance filter and update totals
                    applyZeroBalanceFilterForSewing();

                    // show or disable Load More button depending on returned rows
                    var $btnLoad = $('#btnLoadMoreLine');
                    if (returned >= lineWiseLimit) {
                        $btnLoad.show().prop('disabled', false).text('Load More');
                    } else {
                        // no more data available -> show disabled button with message
                        $btnLoad.show().prop('disabled', true).text('No more data');
                    }
                },
                error: function(xhr, status, err) {
                    if (status === 'timeout') {
                        alert('Search timed out. Try a narrower search or contact admin.');
                    } else {
                        console.error('Search error', status, err);
                        alert('Search failed: ' + status);
                    }
                },
                complete: function() {
                    try {
                        $('#btnSearchLine').prop('disabled', false);
                        $('#searchSpinner').hide();
                    } catch (e) {}
                }
            });
        }

        function filterTable() {
            var raw = $('#myInputColor').val() || '';
            var searchVal = raw.toLowerCase();
            var searchDigits = raw.replace(/\D/g, '');
            var totalInputQty = 0;
            var totalOutputQty = 0;
            var totalBalanceQty = 0;

            $('#tblColorWiseBody tr').each(function() {
                var rowSO = $(this).find('td').eq(1).text() || '';
                var rowSOText = rowSO.toLowerCase();
                var rowSODigits = rowSO.replace(/\D/g, '');
                var inputQty = parseFloat($(this).find('td').eq(6).text()) || 0;
                var outputQty = parseFloat($(this).find('td').eq(7).text()) || 0;
                var balanceQty = parseFloat($(this).find('td').eq(9).text()) || 0;

                var matched = false;
                if (searchVal === '' || rowSOText.indexOf(searchVal) !== -1) matched = true;
                if (!matched && searchDigits !== '' && rowSODigits.indexOf(searchDigits) !== -1) matched = true;

                if (matched) {
                    $(this).show();
                    totalInputQty += inputQty;
                    totalOutputQty += outputQty;
                    totalBalanceQty += balanceQty;
                } else {
                    $(this).hide();
                }
            });

            $('#totalInputQty').text(Math.round(totalInputQty));
            $('#totalOutputQty').text(Math.round(totalOutputQty));
            $('#totalBalanceQty').text(Math.round(totalBalanceQty));
        }

        function calculateTotals() {
            var totalInputQty = 0;
            var totalOutputQty = 0;
            var totalBalanceQty = 0;

            $('#tblColorWiseBody tr').each(function() {
                var inputQty = parseFloat($(this).find('td').eq(6).text()) || 0;
                var outputQty = parseFloat($(this).find('td').eq(7).text()) || 0;
                var balanceQty = parseFloat($(this).find('td').eq(9).text()) || 0;

                totalInputQty += inputQty;
                totalOutputQty += outputQty;
                totalBalanceQty += balanceQty;
            });

            $('#totalInputQty').text(Math.round(totalInputQty));
            $('#totalOutputQty').text(Math.round(totalOutputQty));
            $('#totalBalanceQty').text(Math.round(totalBalanceQty));
        }

        function filterSO() {
            var searchVal = $('#myInputSO').val().toLowerCase();
            var allHtml = $('#optSO').data('allOptions') || $('#optSO').html();
            if (!allHtml) return;
            var $wrapper = $('<select>' + allHtml + '</select>');
            var $opts = $wrapper.find('option');
            var newHtml = '';
            $opts.each(function() {
                var txt = $(this).text().toLowerCase();
                var val = $(this).attr('value') || '';
                if (searchVal === '' || txt.indexOf(searchVal) !== -1) {
                    newHtml += '<option value="' + $('<div>').text(val).html() + '">' + $('<div>').text($(this).text()).html() + '</option>';
                }
            });
            if (newHtml === '') {
                newHtml = '<option>-- No match --</option>';
            }
            $('#optSO').html(newHtml);
        }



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
            try {
                // only set title/header if the clicked tab is visible
                var el = evt.currentTarget;
                var visible = true;
                if (el) {
                    var cs = window.getComputedStyle ? window.getComputedStyle(el) : el.style;
                    if (cs && cs.display === 'none') visible = false;
                }
                if (visible) {
                    var label = (el && (el.innerText || el.textContent)) || '';
                    label = label.trim();
                    if (label) {
                        document.title = label;
                        var hdr = document.getElementById('STYLE');
                        if (hdr) hdr.innerText = label;
                    }
                }
            } catch (e) {}
        }

        function onGetLine() {
            var opid = 4;
            $.ajax({
                type: 'POST',
                url: 'ajaxViewQtyCheck.php',
                data: {
                    opid: opid
                },
                success: function(html) {
                    document.getElementById("optLine").innerHTML = "";
                    document.getElementById("optLine").innerHTML = html;
                }
            });
        }

        function onCMonth() {
            var opid = 8;
            $.ajax({
                type: 'POST',
                url: 'ajaxViewQtyCheck.php',
                data: {
                    opid: opid
                },
                success: function(html) {
                    $('#tblCMonthWiseBody').html(html);
                }
            });
        }

        function onCMonthFin() {
            var opid = 9;
            $.ajax({
                type: 'POST',
                url: 'ajaxViewQtyCheck.php',
                data: {
                    opid: opid
                },
                success: function(html) {
                    $('#tblCMonthWiseBodyFin').html(html);
                }
            });
        }

        function onGetSO() {
            var opid = 5;
            var LINENO = document.getElementById("optLine").value;
            var lenLine = LINENO.length;
            if (lenLine < 10) {
                $.ajax({
                    type: 'POST',
                    url: 'ajaxViewQtyCheck.php',
                    data: {
                        opid: opid,
                        LINENO: LINENO
                    },
                    success: function(html) {
                        document.getElementById("optSO").innerHTML = "";
                        document.getElementById("optSO").innerHTML = html;
                        $('#optSO').data('allOptions', html);
                    }
                });
            } else {
                alert("Plz select Line number");
            }
        }

        function onDisplaySO() {
            var LINENO = document.getElementById("optLine").value;
            var lenLine = LINENO.length;
            var SONO = document.getElementById("optSO").value;
            var lenSO = SONO.length;

            if ((lenLine == 0 || lenLine < 10) && lenSO == 10) {
                var opid = 6;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxViewQtyCheck.php',
                    data: {
                        opid: opid,
                        LINENO: LINENO,
                        SONO: SONO
                    },
                    success: function(html) {
                        $('#tblInputBody').html(html);
                        // round numeric columns and totals
                        formatTableIntegers('tblInput');
                        updateTotalForInput();
                    }
                });

                var opid = 7;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxViewQtyCheck.php',
                    data: {
                        opid: opid,
                        LINENO: LINENO,
                        SONO: SONO
                    },
                    success: function(html) {
                        $('#tblOutputBody').html(html);
                        formatTableIntegers('tblOutput');
                        updateTotalForOutput();
                    }
                });
                var opid = 11;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxViewQtyCheck.php',
                    data: {
                        opid: opid,
                        LNNUM: LINENO,
                        SONUM: SONO
                    },
                    success: function(html) {
                        $('#tblPadOutputBody').html(html);
                        formatTableIntegers('tblPadOutput');
                        updateTotalForPadOutput();
                    }
                });
            } else {
                alert("Plz select valid SO (or select Line and SO)");
            }
        }

        function searchSO() {
            var SONO = document.getElementById('myInputSO').value.trim();
            if (SONO.length < 3) {
                alert('Plz enter a valid Sales Order (min 3 chars)');
                return;
            }
            var LINENO = ''; 

            // Input details
            $.ajax({
                type: 'POST',
                url: 'ajaxViewQtyCheck.php',
                data: {
                    opid: 6,
                    LINENO: LINENO,
                    SONO: SONO
                },
                success: function(html) {
                    $('#tblInputBody').html(html);
                    formatTableIntegers('tblInput');
                    updateTotalForInput();
                }
            });

            // Sewing output details
            $.ajax({
                type: 'POST',
                url: 'ajaxViewQtyCheck.php',
                data: {
                    opid: 7,
                    LINENO: LINENO,
                    SONO: SONO
                },
                success: function(html) {
                    $('#tblOutputBody').html(html);
                    formatTableIntegers('tblOutput');
                    updateTotalForOutput();
                }
            });

            // PAD sewing output details
            $.ajax({
                type: 'POST',
                url: 'ajaxViewQtyCheck.php',
                data: {
                    opid: 11,
                    LNNUM: LINENO,
                    SONUM: SONO
                },
                success: function(html) {
                    $('#tblPadOutputBody').html(html);
                    formatTableIntegers('tblPadOutput');
                    updateTotalForPadOutput();
                }
            });
        }

        function updateTotalForInput() {
            var totalQtyPart = 0;
            var totalQtyPc = 0;

            $('#tblInputBody tr').each(function() {
                var qtyPart = parseFloat($(this).find('td').eq(5).text()) || 0;
                var qtyPc = parseFloat($(this).find('td').eq(6).text()) || 0;

                totalQtyPart += qtyPart;
                totalQtyPc += qtyPc;
            });

            $('#totalInputQtyPart').text(Math.round(totalQtyPart));
            $('#totalInputQtyPc').text(Math.round(totalQtyPc));
        }

        function updateTotalForOutput() {
            var totalQty = 0;

            $('#tblOutputBody tr').each(function() {
                var qty = parseFloat($(this).find('td').eq(4).text()) || 0;
                totalQty += qty;
            });

            $('#totalOutputQtyPc').text(Math.round(totalQty));
        }

        function updateTotalForPadOutput() {
            var totalQty = 0;

            // PAD table has QTY in column index 4
            $('#tblPadOutputBody tr').each(function() {
                var qty = parseFloat($(this).find('td').eq(4).text()) || 0;
                totalQty += qty;
            });

            $('#totalPadOutputQtyPc').text(Math.round(totalQty));
        }


        function onClear() {
            document.getElementById("optSO").innerHTML = "";
            document.getElementById("tblInputBody").innerHTML = "";
            document.getElementById("tblOutputBody").innerHTML = "";
            document.getElementById("tblPadOutputBody").innerHTML = "";
            onClearPacking();
        }

        // Load LINENO dropdown after selecting SO
        function onLoadLinenoDropdown() {
            var SONO = document.getElementById("optSO").value;
            var lenSO = SONO.length;

            if (lenSO == 10) {
                var opid = 12;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxViewQtyCheck.php',
                    data: {
                        opid: opid,
                        SONO: SONO
                    },
                    success: function(html) {
                        document.getElementById("optLineNoFilter").innerHTML = html;
                    }
                });
            }
        }

        // Load Date dropdown after selecting LINENO
        function onLoadDateDropdown() {
            var SONO = document.getElementById("optSO").value;
            var LINENO = document.getElementById("optLineNoFilter").value;
            var lenSO = SONO.length;
            var lenLine = LINENO.length;

            if (lenSO == 10 && lenLine < 10) {
                var opid = 13;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxViewQtyCheck.php',
                    data: {
                        opid: opid,
                        SONO: SONO,
                        LINENO: LINENO
                    },
                    success: function(html) {
                        document.getElementById("optDateFilter").innerHTML = html;
                    }
                });
            }
        }

        // Filter data by LINENO and Date
        function onFilterByLinenoDate() {
            var SONO = document.getElementById("optSO").value;
            var LINENO = document.getElementById("optLineNoFilter").value;
            var BUDAT = document.getElementById("optDateFilter").value;
            var lenSO = SONO.length;
            var lenLine = LINENO.length;

            if (lenSO == 10 && lenLine < 10 && BUDAT.length > 0) {
                var opid = 14;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxViewQtyCheck.php',
                    data: {
                        opid: opid,
                        LINENO: LINENO,
                        SONO: SONO,
                        BUDAT: BUDAT
                    },
                    success: function(html) {
                        var response = JSON.parse(html);
                        $('#tblInputBody').html(response.input);
                        $('#tblOutputBody').html(response.output);
                        $('#tblPadOutputBody').html(response.padoutput);
                        formatTableIntegers('tblInput');
                        formatTableIntegers('tblOutput');
                        formatTableIntegers('tblPadOutput');
                        updateTotalForInput();
                        updateTotalForOutput();
                        updateTotalForPadOutput();
                    }
                });
            } else {
                alert("Please select LINENO and Date");
            }
        }

        // for master report
        function onGetFLOOR() {
            var opid = 1;
            $.ajax({
                type: 'POST',
                url: 'ajaxViewMasterReport.php',
                data: {
                    opid: opid
                },
                success: function(html) {
                    document.getElementById("optFLOOR").innerHTML = "";
                    document.getElementById("optFLOOR").innerHTML = html;

                    document.getElementById("optFLOOR1").innerHTML = "";
                    document.getElementById("optFLOOR1").innerHTML = html;
                    document.getElementById("optFLOOR1S").innerHTML = "";
                    document.getElementById("optFLOOR1S").innerHTML = html;
                    document.getElementById("optFLOOR1SI").innerHTML = "";
                    document.getElementById("optFLOOR1SI").innerHTML = html;


                }
            });
        }

        function onLoadDate() {
            var opid = 2;
            $.ajax({
                type: 'POST',
                url: 'ajaxViewMasterReport.php',
                data: {
                    opid: opid
                },
                success: function(rdate) {
                    // No-op here: do not clear report date inputs so defaults remain.
                }
            });
        }

        function onMasterReport(param) {
            var opid = 3;
            var pFLOOR = '';
            if (param === 1) {
                pFLOOR = document.getElementById("optFLOOR").value;
            } else if (param === 2) {
                pFLOOR = document.getElementById("optLINEE").value;
            }
            var fDate = document.getElementById('fDate').value;
            var tDate = document.getElementById('tDate').value;
            $.ajax({
                type: 'POST',
                url: 'ajaxViewMasterReport.php',
                data: {
                    opid: opid,
                    pFLOOR: pFLOOR,
                    fDate: fDate,
                    tDate: tDate
                },
                success: function(html) {
                    $('#tblMasterReportBody').html(html);
                    // format numeric columns then fill Sew - PAD column
                    formatTableIntegers('tblMasterReport');
                    computeSewPad();
                }
            });
        }

        function computeSewPad() {
            var tbody = document.getElementById('tblMasterReportBody');
            if (!tbody) return;
            var rows = tbody.getElementsByTagName('tr');
            var totalSewInput = 0;
            var totalSewQC = 0;
            var totalFin = 0;
            var totalSewPad = 0;

            // remove existing total row if present
            for (var ri = rows.length - 1; ri >= 0; ri--) {
                var rcheck = rows[ri];
                if (rcheck && rcheck.classList && rcheck.classList.contains('master-total-row')) {
                    rcheck.parentNode.removeChild(rcheck);
                }
            }

            for (var i = 0; i < rows.length; i++) {
                var r = rows[i];
                if (r.style.display === 'none') continue;
                var cells = r.getElementsByTagName('td');
                var sewQC = 0,
                    fin = 0;
                var sewInput = 0;
                if (cells[7]) sewInput = parseFloat(cells[7].innerText.replace(/,/g, '')) || 0;
                if (cells[8]) sewQC = parseFloat(cells[8].innerText.replace(/,/g, '')) || 0;
                if (cells[9]) fin = parseFloat(cells[9].innerText.replace(/,/g, '')) || 0;
                var diff = sewQC - fin;
                if (cells[10]) {
                    cells[10].innerText = diff;
                } else {
                    var td = document.createElement('td');
                    td.innerText = diff;
                    r.appendChild(td);
                }

                // accumulate totals
                totalSewInput += sewInput;
                totalSewQC += sewQC;
                totalFin += fin;
                totalSewPad += diff;
            }

            // append totals row with correct colspan/alignment
            var tr = document.createElement('tr');
            tr.className = 'master-total-row';

            // hidden CKEY cell
            var td0 = document.createElement('td');
            td0.style.display = 'none';
            td0.innerText = '-';
            tr.appendChild(td0);

            // Label spanning LINE..Product Type (columns 1..6 -> colspan 6)
            var tdLabel = document.createElement('td');
            tdLabel.colSpan = 6;
            tdLabel.innerText = 'Grand Total :';
            tdLabel.style.fontWeight = 'bold';
            tdLabel.style.textAlign = 'right';
            tr.appendChild(tdLabel);

            // Sewing Input (col 7)
            var tdSewIn = document.createElement('td');
            tdSewIn.innerText = Math.round(totalSewInput);
            tdSewIn.style.fontWeight = 'bold';
            tdSewIn.style.textAlign = 'left';
            tr.appendChild(tdSewIn);

            // Sewing QC Pass (col 8)
            var tdSewQC = document.createElement('td');
            tdSewQC.innerText = Math.round(totalSewQC);
            tdSewQC.style.fontWeight = 'bold';
            tdSewQC.style.textAlign = 'left';
            tr.appendChild(tdSewQC);

            // Finishing Prod (col 9)
            var tdFin = document.createElement('td');
            tdFin.innerText = Math.round(totalFin);
            tdFin.style.fontWeight = 'bold';
            tdFin.style.textAlign = 'left';
            tr.appendChild(tdFin);

            // Sew - PAD (col 10)
            var tdSewPad = document.createElement('td');
            tdSewPad.innerText = Math.round(totalSewPad);
            tdSewPad.style.fontWeight = 'bold';
            tdSewPad.style.textAlign = 'left';
            tr.appendChild(tdSewPad);

            tbody.appendChild(tr);
        }

        function onGetLINEE() {
            var PFLOOR = document.getElementById("optFLOOR").value;
            var lenFLOOR = PFLOOR.length;
            if (lenFLOOR === 18) {
                PFLOOR = 'FLOOR-01'
            }
            var opid = 4;
            $.ajax({
                type: 'POST',
                url: 'ajaxViewMasterReport.php',
                data: {
                    opid: opid,
                    PFLOOR: PFLOOR
                },
                success: function(html) {
                    document.getElementById("optLINEE").innerHTML = "";
                    document.getElementById("optLINEE").innerHTML = html;
                }
            });
        }


        function onPackingDisplay() {
            var opid = 5;
            pFLOOR = document.getElementById("optFLOOR1").value;
            var pfDate = document.getElementById('pfDate').value;
            var ptDate = document.getElementById('ptDate').value;
            $.ajax({
                type: 'POST',
                url: 'ajaxViewMasterReport.php',
                data: {
                    opid: opid,
                    pFLOOR: pFLOOR,
                    pfDate: pfDate,
                    ptDate: ptDate
                },
                success: function(html) {
                    $('#tblPackingReportBody').html(html);
                    formatTableIntegers('tblPackingReport');
                    computeAndInsertFloorTotals();
                    onTotalWIPModal();
                }
            });
        }

        function onTotalWIPModal() {
            var FTQTY = 0;
            var DFQTY = 0;
            var RJQTY = 0;
            var ADQTY = 0;
            var TOQTY = 0;
            $("#tblPackingReportBody tr.pITEM").each(function() {
                if ($(this).is(':hidden')) return; // only visible rows
                var lvFTQTY = parseInt($(this).find("td.FTQTY").text()) || 0;
                var lvDFQTY = parseInt($(this).find("td.DFQTY").text()) || 0;
                var lvRJQTY = parseInt($(this).find("td.RJQTY").text()) || 0;
                var lvADQTY = parseInt($(this).find("td.ADQTY").text()) || 0;
                var lvTOQTY = parseInt($(this).find("td.TOQTY").text()) || 0;

                FTQTY += lvFTQTY;
                DFQTY += lvDFQTY;
                RJQTY += lvRJQTY;
                ADQTY += lvADQTY;
                TOQTY += lvTOQTY;
            })
            document.getElementById("MFTQTY").innerText = "";
            document.getElementById("MFTQTY").innerText = FTQTY;

            document.getElementById("MDFQTY").innerText = "";
            document.getElementById("MDFQTY").innerText = DFQTY;

            document.getElementById("MRJQTY").innerText = "";
            document.getElementById("MRJQTY").innerText = RJQTY;

            document.getElementById("MADQTY").innerText = "";
            document.getElementById("MADQTY").innerText = ADQTY;

            document.getElementById("MTOQTY").innerText = "";
            document.getElementById("MTOQTY").innerText = TOQTY;

        }

        // Recalculate grand totals for Sewing Input table based on visible rows
        function recalcSewingInputGrandTotals() {
            var prdTot = 0,
                defTot = 0,
                rejTot = 0,
                adjTot = 0,
                totTot = 0;
            $("#tblSewingInputReportBody tr.pITEM").each(function() {
                if ($(this).is(':hidden')) return;
                prdTot += parseFloat($(this).find('td').eq(8).text()) || 0;
                defTot += parseFloat($(this).find('td').eq(9).text()) || 0;
                rejTot += parseFloat($(this).find('td').eq(10).text()) || 0;
                adjTot += parseFloat($(this).find('td').eq(11).text()) || 0;
                totTot += parseFloat($(this).find('td').eq(12).text()) || 0;
            });
            document.getElementById("SIPrdTot").innerText = prdTot;
            document.getElementById("SIDefTot").innerText = defTot;
            document.getElementById("SIRejTot").innerText = rejTot;
            document.getElementById("SIAdjTot").innerText = adjTot;
            document.getElementById("SITotTot").innerText = totTot;
        }

        // Recalculate grand totals for PAD Sewing table based on visible rows
        function recalcSewingGrandTotals() {
            var FTQTY = 0,
                DFQTY = 0,
                RJQTY = 0,
                ADQTY = 0,
                TOQTY = 0;
            $("#tblSewingReportBody tr.pITEM").each(function() {
                if ($(this).is(':hidden')) return;
                FTQTY += parseFloat($(this).find('td').eq(8).text()) || 0;
                DFQTY += parseFloat($(this).find('td').eq(9).text()) || 0;
                RJQTY += parseFloat($(this).find('td').eq(10).text()) || 0;
                ADQTY += parseFloat($(this).find('td').eq(11).text()) || 0;
                TOQTY += parseFloat($(this).find('td').eq(12).text()) || 0;
            });
            document.getElementById("SFTQTY").innerText = FTQTY;
            document.getElementById("SDFQTY").innerText = DFQTY;
            document.getElementById("SRJQTY").innerText = RJQTY;
            document.getElementById("SADQTY").innerText = ADQTY;
            document.getElementById("STOQTY").innerText = TOQTY;
        }

        function onClearPacking() {
            document.getElementById("MFTQTY").innerText = "";
            document.getElementById("MDFQTY").innerText = "";
            document.getElementById("MRJQTY").innerText = "";
            document.getElementById("MADQTY").innerText = "";
            document.getElementById("MTOQTY").innerText = "";
        }
    </script>

    <style>
        .w3-bar .w3-button {
            padding: 14px 24px !important;
            font-size: 14px;
            border-radius: 12px !important;
            margin: 2px;
        }

        .fa-file-excel,
        .fa-download {
            border: none
        }

        .btn-excel {
            padding: 8px 14px;
            background: green;

            color: white;
            border: 2px solid green;
            border-radius: 5px;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-excel:hover {
            background: white;
            color: green;
        }

        .btn-pdf {
            padding: 8px 14px;
            background: red;
            color: white;
            border: 2px solid red;
            border-radius: 5px;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-pdf:hover {
            background: white;
            color: red;
        }

        .packing-wrapper {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            flex-wrap: wrap;
        }

        .packing-left {
            flex: 1;
            min-width: 280px;
        }

        .packing-left {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: flex-end;
            min-width: 250px;
        }

        .floor-select {
            width: 200px;
        }

        .packing-left form {
            margin-bottom: 8px;
        }

        @media (max-width: 992px) {
            .packing-wrapper {
                flex-direction: column;
            }

            .packing-left {
                justify-content: flex-start;
                margin-top: 15px;
            }
        }

        .dropdown-icon {
            border: none;
        }

        .dropdown-btn {
            border: 1px solid #313030;
            background: #f7f7f7;
            color: #222;
            cursor: pointer;
            font-size: 16px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background .15s ease, border-color .15s ease, color .15s ease;
        }

        .dropdown-btn:hover {
            background: #e9e9e9;
            border-color: #bdbdbd;
        }

        .filter-btn {
            border: 0;
            background: transparent;
            cursor: pointer;
            padding: 0 4px;
            font-size: 14px
        }

        .filter-menu {
            position: absolute;
            background: #fff;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-shadow: 2px 4px 10px rgba(0, 0, 0, 0.12);
            z-index: 9999;
            min-width: 220px;
            padding: 6px 0;
            font-size: 14px;
        }

        .filter-menu ul {
            list-style: none;
            margin: 0;
            padding: 4px;
            border: none;
        }

        .filter-menu li {
            padding: 8px 10px;
            cursor: pointer
        }

        .filter-menu li:hover {
            background: #f1f1f1
        }

        .filter-btn:focus {
            outline: none;
            box-shadow: none
        }

        .filter-btn:active {
            outline: none
        }

        .filter-btn::-moz-focus-inner {
            border: 0
        }

        .filter-btn {
            -webkit-tap-highlight-color: transparent
        }

        .filter-menu:focus {
            outline: none
        }

        /* Table full-grid borders for Sewing: All details */
        #tblLineWise {
            border-collapse: collapse;
        }

        #tblLineWise th,
        #tblLineWise td {
            border: 1px solid #3b3838;
            background-clip: padding-box;
            /* ensure backgrounds don't cover borders */
        }

        /* make all cell borders uniform (override per-column left borders) */
        #tblLineWise thead th,
        #tblLineWise tbody td,
        #tblLineWise tfoot td {
            border-left: 1px solid #3b3838 !important;
        }

        /* Color subtotal row (Lightest) */
        .color-total-row {
            background: #7fc8e3 !important;
            border-top: 1px solid #b6dbff;
            color: black !important;
        }

        .color-total-row .color-label {
            text-align: center;
            font-weight: bold;
            color: black !important;
            background: #7fc8e3 !important;
        }


        /* Sales-order subtotal row */
        .sale-total-row {
            background: #3591aa !important;
            border-top: 1px solid #d0d0d0;
            color: white !important;
            text-align: right
        }

        .sale-total-row .sale-label {
            text-align: right;
            font-weight: bold;
            padding-left: 8px;
            background: #3591aa !important;
            color: white !important;
        }


        /* Line subtotal row */
        .line-total-row {
            background: #24773c !important;
            color: white !important;
            border-top: 1px solid #c7ecd0;
        }

        .line-total-row .line-label {
            text-align: right;
            font-weight: bold;
            background: #24773c !important;
            color: white !important;
        }


        /* Floor subtotal row (Darkest) */
        .floor-total-row {
            background: #851414 !important;
            color: white !important;
            border-top: 2px solid #f5c6c2;
        }

        .floor-total-row .floor-label {
            text-align: center;
            font-weight: bold;
            background: #851414 !important;
            color: white !important;
        }

        .floor-total-row td {
            padding-top: 8px;
            padding-bottom: 8px;
        }

        /* -- Column group backgrounds for Sewing: All details (tblLineWise) -- */
        #tblLineWise thead th:nth-child(-n+7),
        #tblLineWise tbody td:nth-child(-n+7),
        #tblLineWise tfoot td:nth-child(-n+7) {
            background: #f6f2f5;
            color: #000;
        }

        #tblLineWise thead th:nth-child(8),
        #tblLineWise tbody td:nth-child(8),
        #tblLineWise tfoot td:nth-child(8) {
            background: #f8f3e3;
            color: #000;
            border-left: 3px solid rgba(0, 0, 0, 0.01);
        }

        #tblLineWise thead th:nth-child(9),
        #tblLineWise thead th:nth-child(10),
        #tblLineWise thead th:nth-child(11),
        #tblLineWise tbody td:nth-child(9),
        #tblLineWise tbody td:nth-child(10),
        #tblLineWise tbody td:nth-child(11),
        #tblLineWise tfoot td:nth-child(9),
        #tblLineWise tfoot td:nth-child(10),
        #tblLineWise tfoot td:nth-child(11) {
            background: #cfe5ff;
            color: #000;
            border-left: 3px solid rgba(0, 0, 0, 0.01);
        }

        #tblLineWise thead th:nth-child(12),
        #tblLineWise thead th:nth-child(13),
        #tblLineWise thead th:nth-child(14),
        #tblLineWise tbody td:nth-child(12),
        #tblLineWise tbody td:nth-child(13),
        #tblLineWise tbody td:nth-child(14),
        #tblLineWise tfoot td:nth-child(12),
        #tblLineWise tfoot td:nth-child(13),
        #tblLineWise tfoot td:nth-child(14) {
            background: #c9f0da;
            color: #000;
            border-left: 3px solid rgba(0, 0, 0, 0.01);
        }
    </style>
</head>

<body class="w3-small" onload="onLoadDisplay()">
    <div class="w3-row w3-blue-grey">
        <div class="w3-col s2  w3-center w3-border-left">
            <a href="initialPage.php">
                <p id="SONO"> BACK </p>
            </a>
        </div>
        <div class="w3-col s4  w3-center w3-border-left">
            <p id="BUYER"> INPUT & OUTPUT BALANCE CHECK</p>
        </div>
        <div class="w3-col s3  w3-center w3-border-left">
            <p id="STYLE">REPORT</p>
        </div>
        <div class="w3-col s3  w3-center">
            <p id="COLOR">DISPLAY</p>
        </div>
    </div>
    <div class="w3-container">
        <p>Report will be display on each tab</p>
        <div class="w3-bar w3-black">
            <button class="w3-bar-item w3-button tablink" style="display: none;" disabled>Sewing:Color wise</button>
            <button class="w3-bar-item w3-button tablink" onclick="openCity(event,'TABAB')">Sewing: All details </button>
            <button class="w3-bar-item w3-button tablink" onclick="openCity(event,'TABAC')">All Entry Date </button>
            <button class="w3-bar-item w3-button tablink" style="display: none;" onclick="openCity(event,'TABAD')">Sewing: Month(Current) </button>
            <button class="w3-bar-item w3-button tablink" style="display: none;" onclick="openCity(event,'TABAE')">PAD Sewing: Month(Current)</button>
            <button class="w3-bar-item w3-button tablink" onclick="openCity(event,'TABAF')">Comparison Report</button>
            <button class="w3-bar-item w3-button tablink" onclick="openCity(event,'TABAI')">Sewing Sizes Report</button> <button class="w3-bar-item w3-button tablink" onclick="openCity(event,'TABAH')">PAD Sewing Sizes Report</button>
            <button class="w3-bar-item w3-button tablink" onclick="openCity(event,'TABAG')">Packing Sizes Report</button>
        </div>

        <div id="TABAA" class="w3-container w3-border city" style="display: none;">

            <div class="w3-row">
                <input id="myInputColor" type="text" placeholder="Search by SO...">
                <input id="myInpChkColor" class="w3-check" type="checkbox" checked="checked" onclick="onZero(2)">
                <label>With Balance 0.00 QTY</label>
            </div>
            <div class="w3-row" style="overflow-y:scroll;">
                <table class="w3-table-all w3-striped w3-hoverable" id="tblColorWise">
                    <thead>
                        <tr class="w3-light-grey">
                            <th>Line</th>
                            <th>SO</th>
                            <th>Buyer</th>
                            <th>Style</th>
                            <th>Color</th>
                            <th>Product Type</th>
                            <th>Input QTY</th>
                            <th>Output QTY</th>
                            <th>Sew Rej QTY</th>
                            <th>Balance QTY</th>
                        </tr>
                    </thead>
                    <tbody id="tblColorWiseBody">
                    </tbody>
                    <tfoot>
                        <tr style="font-weight: bold;">
                            <td colspan="5" style="text-align: left;">Total:</td>
                            <td id="totalInputQty">0</td>
                            <td id="totalOutputQty">0</td>
                            <td id="totalBalanceQty">0</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <br>
            <div id="id01" class="w3-modal">
                <div class="w3-modal-content">
                    <header class="w3-container w3-white">
                        <p>size display:</p>
                    </header>
                    <div class="w3-container">
                        <span onclick="document.getElementById('id01').style.display='none'"
                            class="w3-button w3-display-topleft">&times;</span>
                        <!--START:Container div dataGrid for Change Input -->
                        <div class="w3-row" style="overflow-y:scroll;">
                            <!--START:DataGrid LineWise -->
                            <table class="w3-table-all  w3-striped w3-hoverable" id="tblSizeModal">
                                <thead>
                                    <tr class="w3-light-grey">
                                        <th>Line</th>
                                        <th>SO</th>
                                        <th>Buyer</th>
                                        <th>Style</th>
                                        <th>Color</th>
                                        <th>Product Type</th>
                                        <th>Size</th>
                                        <th>Input QTY</th>
                                        <th>Output QTY</th>
                                        <th>Balance QTY</th>
                                    </tr>
                                </thead>
                                <tbody id="tblSizeModalBody">
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <footer class="w3-container w3-white">@purbani IT</footer>
                </div>
            </div>
        </div>

        <div id="TABAB" class="w3-container w3-border city" style="display:none">
            <div class="w3-row">
                <input id="myInput" type="text" placeholder="Search..">
                <button id="btnSearchLine" class="w3-button w3-teal" style="margin-left:8px">Search</button>
                <span id="searchSpinner" style="display:none;margin-left:8px;font-weight:bold;color:#00796b">Loading...</span>
                <input id="myInpChk" class="w3-check" type="checkbox" checked="checked" onclick="onZero(1)">
                <label>With Balance 0.00 QTY</label>
            </div>
            <div class="w3-row" style="overflow-y:scroll;">
                <table class="w3-table-all  w3-striped w3-hoverable" id="tblLineWise">
                    <thead>
                        <tr class="w3-light-grey">
                            <th>Line <button class="dropdown-btn" onclick="showFilter(event,'tblLineWise','Line')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th>Sales Order <button class="dropdown-btn" onclick="showFilter(event,'tblLineWise','Sales Order')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th>Buyer <button class="dropdown-btn" onclick="showFilter(event,'tblLineWise','Buyer')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th>Style <button class="dropdown-btn" onclick="showFilter(event,'tblLineWise','Style')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th>Color <button class="dropdown-btn" onclick="showFilter(event,'tblLineWise','Color')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th>Product Type <button class="dropdown-btn" onclick="showFilter(event,'tblLineWise','Product Type')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th>Size <button class="dropdown-btn" onclick="showFilter(event,'tblLineWise','Size')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th>Input QTY</th>
                            <th>Sew QC Pass</th>
                            <th>Sew Rej QTY</th>
                            <th>Sew Balance QTY</th>
                            <th>PAD QC Pass</th>
                            <th>PAD Rej QTY</th>
                            <th>PAD Balance QTY</th>
                        </tr>
                    </thead>
                    <tbody id="tblLineWiseBody">
                    </tbody>
                    <tfoot id="tblLineWiseFoot">
                        <tr style="font-weight: bold; background-color: #efefef;">
                            <td colspan="7" style="text-align: right;">Grand Total:</td>
                            <td id="grandInputQty">0</td>
                            <td id="grandSewQCPass">0</td>
                            <td id="grandSewRejQty">0</td>
                            <td id="grandSewBalanceQty">0</td>
                            <td id="grandPadQCPass">0</td>
                            <td id="grandPadRejQty">0</td>
                            <td id="grandPadBalanceQty">0</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <br>
            <button id="btnLoadMoreLine" style="display:none; margin-top:8px;" class="w3-button w3-blue">Load More</button>
        </div>

        <div id="TABAC" class="w3-container w3-border city w3-small" style="display:none">
            <p style="font-weight: bold;">Entry Date Check For Input & Output</p>
            <div class="w3-row">
                <select id="optLine" class="w3-select w3-border" style="width:25%;">
                    <option>-- Select Line --</option>
                </select>
                <br>
                <select id="optSO" class="w3-select w3-border" style="width:25%; margin-top:5px;">
                    <option>-- Select SO --</option>
                </select>

                <button class="w3-button w3-teal" onclick="onGetSO()" style="margin-left:10px">Get Sales Order</button>
                <button class="w3-button w3-teal" onclick="onDisplaySO()" style="margin-left:10px">Display Sales Order Details</button>

                <div class="w3-row" style="display:flex; align-items:flex-end;">
                    <!-- Comment RIFAT -->
                    <!-- <input id="myInputSO" type="text" placeholder="Search Sales Order" class="w3-input w3-border" style="width:25%; margin-top:6px;" /> -->
                    <div style="display:flex; width:30%; margin-top:6px;">
                        <input
                            id="myInputSO"
                            type="text"
                            placeholder="Search Sales Order"
                            class="w3-input w3-border"
                            style="border-radius:4px 0 0 4px;" />

                        <button
                            type="button"
                            class="w3-button w3-blue"
                            onclick="searchSO()"
                            style="border-radius:0 4px 4px 0;
                            width: 50%;">
                            Search
                         </button>
                    </div>

                </div>
            </div>
            <br>

            <br>
            <p style="font-weight: bold;">Input Details:</p>
            <div class="w3-row" style="overflow-y:scroll;">
                <table class="w3-table-all  w3-striped w3-hoverable" id="tblInput">
                    <thead>
                        <tr class="w3-light-grey">
                            <!-- <th>Date</th> -->
                            <!-- <th>LINENO</th> -->
                            <th>Date <button class="filter-btn" onclick="showFilter(event, 'tblInput', 'Date')"><i class="fa-solid fa-square-caret-down btn-size" style="color: black; border: none;"></i></button></th>
                            <th>Lineno <button class="filter-btn" onclick="showFilter(event, 'tblInput', 'Lineno')"><i class="fa-solid fa-square-caret-down btn-size" style="color: black; border: none;"></i></button></th>
                            <th>Color <button class="filter-btn" onclick="showFilter(event, 'tblInput', 'Color')"><i class="fa-solid fa-square-caret-down btn-size" style="color: black; border: none;"></i></button></th>
                            <th>Product Type <button class="filter-btn" onclick="showFilter(event, 'tblInput', 'Product Type')"><i class="fa-solid fa-square-caret-down btn-size" style="color: black;border: none;"></i></button></th>
                            <th>NOP</th>
                            <th>QTY(Part)</th>
                            <th>QTY(Pc Input)</th>
                        </tr>
                    </thead>
                    <tbody id="tblInputBody">
                    </tbody>
                    <tfoot>
                        <tr style="font-weight: bold;">
                            <td colspan="5" style="text-align: left;">Total:</td>
                            <td id="totalInputQtyPart">0</td>
                            <td id="totalInputQtyPc">0</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p style="font-weight: bold;">Sewing Output Details:</p>
            <div class="w3-row" style="overflow-y:scroll;">
                <table class="w3-table-all  w3-striped w3-hoverable" id="tblOutput">
                    <thead>
                        <tr class="w3-light-grey">
                            <!-- <th>Date</th> -->
                            <!-- <th>LINENO</th> -->
                            <th>Date <button class="filter-btn" onclick="showFilter(event, 'tblOutput', 'Date')"><i class="fa-solid fa-square-caret-down btn-size" style="color: black; border: none;"></i></button></th>
                            <th>LINENO <button class="filter-btn" onclick="showFilter(event, 'tblOutput', 'Lineno')"><i class="fa-solid fa-square-caret-down btn-size" style="color: black; border: none;"></i></button></th>
                            <th>Color <button class="filter-btn" onclick="showFilter(event, 'tblOutput', 'Color')"><i class="fa-solid fa-square-caret-down btn-size" style="color: black; border: none;"></i></button></th>
                            <th>Product Type <button class="filter-btn" onclick="showFilter(event, 'tblOutput', 'Product Type')"><i class="fa-solid fa-square-caret-down btn-size" style="color: black;border: none;"></i></button></th>
                            <th>QTY(Sewing Output)</th>
                        </tr>
                    </thead>
                    <tbody id="tblOutputBody">
                    </tbody>
                    <tfoot>
                        <tr style="font-weight: bold;">
                            <td colspan="4" style="text-align: left;">Total:</td>
                            <td id="totalOutputQtyPc">0</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <p style="font-weight: bold;">PAD Sewing Output Details:</p>
            <div class="w3-row" style="overflow-y:scroll;">
                <table class="w3-table-all  w3-striped w3-hoverable" id="tblPadOutput">
                    <thead>
                        <tr class="w3-light-grey">
                            <!-- <th>LINENO</th>
                            <th>Date</th> -->
                            <th>Date <button class="filter-btn" onclick="showFilter(event, 'tblPadOutput', 'Date')"><i class="fa-solid fa-square-caret-down btn-size" style="color: black; border: none;"></i></button></th>
                            <th>Lineno <button class="filter-btn" onclick="showFilter(event, 'tblPadOutput', 'Lineno')"><i class="fa-solid fa-square-caret-down btn-size" style="color: black; border: none;"></i></button></th>
                            <th>Color <button class="filter-btn" onclick="showFilter(event, 'tblPadOutput', 'Color')"><i class="fa-solid fa-square-caret-down btn-size" style="color: black; border: none;"></i></button></th>
                            <th>Product Type <button class="filter-btn" onclick="showFilter(event, 'tblPadOutput', 'Product Type')"><i class="fa-solid fa-square-caret-down btn-size" style="color: black;border: none;"></i></button></th>
                            <th>QTY(PAD Sewing Output)</th>
                        </tr>
                    </thead>
                    <tbody id="tblPadOutputBody">
                    </tbody>
                    <tfoot>
                        <tr style="font-weight: bold;">
                            <td colspan="4" style="text-align: left;">Total:</td>
                            <td id="totalPadOutputQtyPc">0</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <br>
        </div>

        <div id="TABAD" class="w3-container w3-border city" style="display:none">
            <div class="w3-row">
                <p>Current Month daily production details:</p>
                <input id="myInputCMonth" type="text" placeholder="Search..">
            </div>
            <div class="w3-row" style="overflow-y:scroll;">
                <table class="w3-table-all  w3-striped w3-hoverable" id="tblCMonthWise">
                    <thead>
                        <tr class="w3-light-grey">
                            <th>No</th>
                            <th>Date</th>
                            <th>LineNo</th>
                            <th>Checked</th>
                            <th>OK</th>
                            <th>Defect(def.count)</th>
                            <th>Reject</th>
                        </tr>
                    </thead>
                    <tbody id="tblCMonthWiseBody">
                    </tbody>
                </table>
            </div>
            <br>
        </div>

        <div id="TABAE" class="w3-container w3-border city" style="display:none">
            <div class="w3-row">
                <p>Finishing:Current Month daily production details:</p>
                <input id="myInputCMonthFin" type="text" placeholder="Search..">
            </div>
            <div class="w3-row" style="overflow-y:scroll;">
                <table class="w3-table-all  w3-striped w3-hoverable" id="tblCMonthWiseFin">
                    <thead>
                        <tr class="w3-light-grey">
                            <th>No</th>
                            <th>Date</th>
                            <th>LineNo</th>
                            <th>Checked</th>
                            <th>OK</th>
                            <th>Defect(def.count)</th>
                            <th>Reject</th>
                        </tr>
                    </thead>
                    <tbody id="tblCMonthWiseBodyFin">
                    </tbody>
                </table>
            </div>
            <br>
        </div>

        <div id="TABAF" class="w3-container w3-border city" style="display:none">
            <div class="w3-row">
                <p>Master Report(sewing to finishing)</p>
                <input type="date" id="fDate" name="fDate">
                <label>TO</label><input type="date" id="tDate" name="tDate"><br>
                <select id="optFLOOR" class="w3-select w3-border" style="width:25%;" onchange="onGetLINEE()">
                    <option>-- Select FLOOR --</option>
                </select>
                <button class="w3-button w3-teal" onclick="onMasterReport(1)">FLOOR:Display Report</button><br>
                <select id="optLINEE" class="w3-select w3-border" style="width:25%;">
                    <option>-- Select LINE --</option>
                </select>
                <button class="w3-button w3-teal" onclick="onMasterReport(2)">LINES: Display Report</button>
            </div>
            <br>
            <div class="w3-row" style="overflow-y:scroll;">
                <table class="w3-table-all  w3-striped w3-hoverable" id="tblMasterReport">
                    <thead>
                        <tr class="w3-light-grey">
                            <th style="display: none;">CKEY</th>
                            <th>LINE</th>
                            <th>SALES ORDER</th>
                            <th>BUYER</th>
                            <th>STYLE</th>
                            <th>COLOR</th>
                            <th>Product Type</th>
                            <th>Sewing Input</th>
                            <th>Sewing QC Pass</th>
                            <th>Pad Sew QC Pass</th>
                            <th>Sew - PAD</th>
                        </tr>
                    </thead>
                    <tbody id="tblMasterReportBody">
                    </tbody>
                </table>
            </div>
            <br>
        </div>

        <div id="TABAG" class="w3-container w3-border city" style="display:none">
            <div class="packing-wrapper">

                <!-- Row 1: Title -->
                <div class="packing-row">
                    <p><strong>Packing Sizes Report</strong></p>
                    <div>
                        <input type="text" id="searchPackingFromSewing" placeholder="Search Pack SO" style="padding: 6px; width: 200px; margin-left:10px;">
                        <button class="w3-button" style="background-color: #ff6666; color: white; border-radius: 5px; font-weight: bold;" onclick="onSearchPackingFromSewing(); return false;">Search Pack SO</button>

                    </div>
                    <br>

                    <label for="pfDate">From</label>
                    <input type="date" id="pfDate" name="pfDate">
                    <label>TO</label>
                    <input type="date" id="ptDate" name="ptDate">
                </div>

                <!-- Row 3: Controls (floor, display, search, download) -->
                <div class="packing-row" style="display:flex; gap:10px; align-items:center;">
                    <select id="optFLOOR1" class="w3-select w3-border floor-select">
                        <option value="">All Floors</option>
                    </select>
                    <button class="w3-button w3-teal" onclick="onPackingDisplay(); return false;">
                        FLOOR: Display Report
                    </button>

                    <form method="POST" action="download_allqty_pack_excel.php" style="margin-left:auto;">
                        <input type="hidden" name="pfDate" id="downloadPackingPfDate">
                        <input type="hidden" name="ptDate" id="downloadPackingPtDate">
                        <input type="hidden" name="pFLOOR" id="downloadPackingFloor">
                        <input type="hidden" name="searchSONO" id="downloadPackingSearch">
                        <button type="submit" class="btn-excel" onclick="return preparePackingDownload('excel')">
                            <i class="fa-solid fa-file-excel"></i> Download Pack Excel
                        </button>
                    </form>
                </div>

            </div>

            <br><br>

            <div class="w3-row" style="overflow-y:scroll;">
                <table class="w3-table-all  w3-striped w3-hoverable" id="tblPackingReport">
                    <thead>
                        <tr class="w3-light-grey">
                            <th style="display: none;">CKEY</th>
                            <th style="color: white; background-color: #ff6666;">FLOOR <button class="dropdown-btn" onclick="showFilter(event,'tblPackingReport','FLOOR')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="color: white; background-color: #ff6666;">SALES ORDER <button class="dropdown-btn" onclick="showFilter(event,'tblPackingReport','SALES ORDER')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="color: white; background-color: #ff6666;">BUYER <button class="dropdown-btn" onclick="showFilter(event,'tblPackingReport','BUYER')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="color: white; background-color: #ff6666;">STYLE <button class="dropdown-btn" onclick="showFilter(event,'tblPackingReport','STYLE')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="color: white; background-color: #ff6666;">COLOR <button class="dropdown-btn" onclick="showFilter(event,'tblPackingReport','COLOR')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="color: white; background-color: #ff6666;">PRODUCT TYPE <button class="dropdown-btn" onclick="showFilter(event,'tblPackingReport','PRODUCT TYPE')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="color: white; background-color: #ff6666;">SIZE <button class="dropdown-btn" onclick="showFilter(event,'tblPackingReport','SIZE')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="color: white; background-color: #ff6666;">QC PASS</th>
                            <th style="color: white; background-color: #ff6666;">DEF QTY</th>
                            <th style="color: white; background-color: #ff6666;">REJ QTY</th>
                            <th style="color: white; background-color: #ff6666;">ADJ QTY</th>
                            <th style="color: white; background-color: #ff6666;">TOTAL CHECK</th>
                        </tr>
                    </thead>
                    <tbody id="tblPackingReportBody">
                    </tbody>
                    <tfoot>
                        <tr class="w3-light-grey" style="font-weight: bold;">
                            <td style="display: none;">-</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td><span style="font-weight:bold">Grand Totals </span></td>
                            <td id="MFTQTY"></td>
                            <td id="MDFQTY"></td>
                            <td id="MRJQTY"></td>
                            <td id="MADQTY"></td>
                            <td id="MTOQTY"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div id="TABAI" class="w3-container w3-border city" style="display:none">
            <div class="packing-wrapper">
                <div class="packing-row">
                    <p><strong>Sewing Sizes Report (Input)</strong></p>
                    <!-- NEW: Search by SO (ignores date range) -->
                    <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px;">
                        <input type="text" id="searchSewingInputSO" placeholder="Search by SO No" style="padding: 6px; width: 200px;">
                        <button class="w3-button" style="background-color: #83a3e9; color: black; border-radius: 5px; font-weight: bold;" onclick="onSewingInputSearch(); return false;">Search SEW SO</button>
                    </div>
                    <label for="sifDate">From</label>
                    <input type="date" id="sifDate" name="sifDate">
                    <label>TO</label>
                    <input type="date" id="sitDate" name="sitDate">
                </div>

                <div class="packing-row" style="display:flex; gap:10px; align-items:center;">
                    <select id="optFLOOR1SI" class="w3-select w3-border floor-select">
                        <option value="">All Floors</option>
                    </select>
                    <button class="w3-button w3-teal" onclick="onSewingInputDisplay(); return false;">
                        FLOOR: Display Report
                    </button>
                    <!-- <input id="myInputSewingInput" type="text" placeholder="Search SO NO"> -->

                    <form method="POST" action="download_allqty_sew_excel.php" style="margin-left:auto;">
                        <input type="hidden" name="pfDate" id="downloadSewingInputPfDate">
                        <input type="hidden" name="ptDate" id="downloadSewingInputPtDate">
                        <input type="hidden" name="pFLOOR" id="downloadSewingInputFloor">
                        <input type="hidden" name="searchSONO" id="downloadSewingInputSearch">
                        <button type="submit" class="btn-excel" onclick="return prepareSewingInputDownload('excel')">
                            <i class="fa-solid fa-file-excel"></i> Download Sewing Excel
                        </button>
                    </form>
                </div>
            </div>

            <br><br>

            <div class="w3-row" style="overflow-y:scroll;">
                <table class="w3-table-all w3-striped w3-hoverable" id="tblSewingInputReport">
                    <thead>
                        <tr class="w3-light-grey">
                            <th style="display: none;">CKEY</th>
                            <th style="background-color: #83a3e9; color: black;">LINE <button class="dropdown-btn" onclick="showFilter(event,'tblSewingInputReport','LINE')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="background-color: #83a3e9; color: black;">SALES ORDER <button class="dropdown-btn" onclick="showFilter(event,'tblSewingInputReport','SALES ORDER')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="background-color: #83a3e9; color: black;">BUYER <button class="dropdown-btn" onclick="showFilter(event,'tblSewingInputReport','BUYER')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="background-color: #83a3e9; color: black;">STYLE <button class="dropdown-btn" onclick="showFilter(event,'tblSewingInputReport','STYLE')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="background-color: #83a3e9; color: black;">COLOR <button class="dropdown-btn" onclick="showFilter(event,'tblSewingInputReport','COLOR')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="background-color: #83a3e9; color: black;">PRODUCT TYPE <button class="dropdown-btn" onclick="showFilter(event,'tblSewingInputReport','PRODUCT TYPE')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="background-color: #83a3e9; color: black;">SIZE <button class="dropdown-btn" onclick="showFilter(event,'tblSewingInputReport','SIZE')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="background-color: #83a3e9; color: black;">QC PASS</th>
                            <th style="background-color: #83a3e9; color: black;">DEF QTY</th>
                            <th style="background-color: #83a3e9; color: black;">REJ QTY</th>
                            <th style="background-color: #83a3e9; color: black;">ADJ QTY</th>
                            <th style="background-color: #83a3e9; color: black;">TOTAL CHECK</th>
                        </tr>
                    </thead>
                    <tbody id="tblSewingInputReportBody">
                    </tbody>
                    <tfoot>
                        <tr class="w3-light-grey" style="font-weight: bold;">
                            <td style="display: none;">-</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td><span style="font-weight:bold">Grand Totals</span></td>
                            <td id="SIPrdTot"></td>
                            <td id="SIDefTot">0</td>
                            <td id="SIRejTot">0</td>
                            <td id="SIAdjTot">0</td>
                            <td id="SITotTot"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div id="TABAH" class="w3-container w3-border city" style="display:none">
            <div class="packing-wrapper">
                <div class="packing-row">
                    <p><strong>PAD Sewing Sizes Report</strong></p>
                    <!-- NEW: Search by SO (ignores date range) -->
                    <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px;">
                        <input type="text" id="searchPADSO" placeholder="Search by SO No" style="padding: 6px; width: 200px;">
                        <button class="w3-button" style="background-color: #90EE90; color: black; border-radius: 5px; font-weight: bold;" onclick="onPADSearch(); return false;">Search PAD SO</button>
                    </div>
                    <label for="spfDate">From</label>
                    <input type="date" id="spfDate" name="spfDate">
                    <label>TO</label>
                    <input type="date" id="sptDate" name="sptDate">
                </div>

                <div class="packing-row" style="display:flex; gap:10px; align-items:center;">
                    <select id="optFLOOR1S" class="w3-select w3-border floor-select">
                        <option value="">All Floors</option>
                    </select>
                    <button class="w3-button w3-teal" onclick="onSewingDisplay(); return false;">
                        FLOOR: Display Report
                    </button>
                    <!-- <input id="myInputSewing" type="text" placeholder="Search SO NO"> -->

                    <form method="POST" action="download_allqty_pad_excel.php" style="margin-left:auto;">
                        <input type="hidden" name="pfDate" id="downloadSewingPfDate">
                        <input type="hidden" name="ptDate" id="downloadSewingPtDate">
                        <input type="hidden" name="pFLOOR" id="downloadSewingFloor">
                        <input type="hidden" name="searchSONUM" id="downloadSewingSearch">
                        <input type="hidden" name="search" id="downloadSewingSearchAlt">
                        <button type="submit" class="btn-excel" onclick="return prepareSewingDownload('excel')">
                            <i class="fa-solid fa-file-excel"></i> Download PAD Excel
                        </button>
                    </form>
                </div>
            </div>

            <br><br>

            <div class="w3-row" style="overflow-y:scroll;">
                <table class="w3-table-all  w3-striped w3-hoverable" id="tblSewingReport">
                    <thead>
                        <tr class="w3-light-grey">
                            <th style="display: none;">CKEY</th>
                            <th style="background-color: #90EE90; color: black;">LINE <button class="dropdown-btn" onclick="showFilter(event,'tblSewingReport','LINE')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="background-color: #90EE90; color: black;">SALES ORDER <button class="dropdown-btn" onclick="showFilter(event,'tblSewingReport','SALES ORDER')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="background-color: #90EE90; color: black;">BUYER <button class="dropdown-btn" onclick="showFilter(event,'tblSewingReport','BUYER')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="background-color: #90EE90; color: black;">STYLE <button class="dropdown-btn" onclick="showFilter(event,'tblSewingReport','STYLE')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="background-color: #90EE90; color: black;">COLOR <button class="dropdown-btn" onclick="showFilter(event,'tblSewingReport','COLOR')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="background-color: #90EE90; color: black;">PRODUCT TYPE <button class="dropdown-btn" onclick="showFilter(event,'tblSewingReport','PRODUCT TYPE')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="background-color: #90EE90; color: black;">SIZE <button class="dropdown-btn" onclick="showFilter(event,'tblSewingReport','SIZE')"><i class="fa-solid fa-angle-down dropdown-icon"></i></button></th>
                            <th style="background-color: #90EE90; color: black;">QC PASS</th>
                            <th style="background-color: #90EE90; color: black;">DEF QTY</th>
                            <th style="background-color: #90EE90; color: black;">REJ QTY</th>
                            <th style="background-color: #90EE90; color: black;">ADJ QTY</th>
                            <th style="background-color: #90EE90; color: black;">TOTAL CHECK</th>
                        </tr>
                    </thead>
                    </thead>
                    <tbody id="tblSewingReportBody">
                    </tbody>
                    <tfoot>
                        <tr class="w3-light-grey" style="font-weight: bold;">
                            <td style="display: none;">-</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td><span style="font-weight:bold">Grand Totals </span></td>
                            <td id="SFTQTY"></td>
                            <td id="SDFQTY"></td>
                            <td id="SRJQTY"></td>
                            <td id="SADQTY"></td>
                            <td id="STOQTY"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

    </div>
    <footer class="w3-container w3-white">@Purbani IT</footer>
</body>

</html>



<script>
    var currentFilterMenu = null;
    // activeFilters maps column index -> filter value (null means no filter)
    var activeFiltersByTable = {};

    // Search Sewing Sizes Report by SO (ignores date range)
    function onSewingInputSearch() {
        var sono = document.getElementById('searchSewingInputSO').value.trim();
        if (sono === '') {
            alert('Please enter a Sales Order number');
            return;
        }
        var pFLOOR = document.getElementById("optFLOOR1SI").value;
        $.ajax({
            type: 'POST',
            url: 'ajaxViewMasterReport.php',
            data: {
                opid: 7, // same opid as display
                searchSONO: sono, // new parameter for backend
                pFLOOR: pFLOOR,
                // do NOT send pfDate/ptDate ? backend should ignore dates when searchSONO is present
            },
            success: function(html) {
                $('#tblSewingInputReportBody').html(html);
                formatTableIntegers('tblSewingInputReport');
                computeAndInsertFloorTotalsFor('tblSewingInputReportBody');

                // recalc grand totals
                var prdTot = 0,
                    defTot = 0,
                    rejTot = 0,
                    adjTot = 0,
                    totTot = 0;
                $("#tblSewingInputReportBody tr.pITEM").each(function() {
                    prdTot += parseFloat($(this).find("td").eq(8).text()) || 0;
                    defTot += parseFloat($(this).find("td").eq(9).text()) || 0;
                    rejTot += parseFloat($(this).find("td").eq(10).text()) || 0;
                    adjTot += parseFloat($(this).find("td").eq(11).text()) || 0;
                    totTot += parseFloat($(this).find("td").eq(12).text()) || 0;
                });
                document.getElementById("SIPrdTot").innerText = prdTot;
                document.getElementById("SIDefTot").innerText = defTot;
                document.getElementById("SIRejTot").innerText = rejTot;
                document.getElementById("SIAdjTot").innerText = adjTot;
                document.getElementById("SITotTot").innerText = totTot;
            },
            error: function() {
                alert("Error fetching data for SO: " + sono);
            }
        });
    }

    // Set default values (today) for common report date inputs if they are empty
    function setDefaultReportDates() {
        var today = new Date().toISOString().slice(0, 10); // YYYY-MM-DD
        var ids = ['fDate', 'tDate', 'pfDate', 'ptDate', 'spfDate', 'sptDate', 'sifDate', 'sitDate', 'idate'];
        ids.forEach(function(id) {
            var el = document.getElementById(id);
            if (el && (!el.value || el.value.trim() === '')) {
                el.value = today;
            }
        });
    }

    // Search Packing Sizes Report by SO (ignores date range)
    function onPackingSearch() {
        var sono = document.getElementById('myInputPacking').value.trim();
        if (sono === '') {
            alert('Please enter a Sales Order number');
            return;
        }
        var pFLOOR = document.getElementById('optFLOOR1').value;
        $.ajax({
            type: 'POST',
            url: 'ajaxViewMasterReport.php',
            data: {
                opid: 5, // packing report opid
                searchSONO: sono,
                pFLOOR: pFLOOR
            },
            success: function(html) {
                $('#tblPackingReportBody').html(html);
                formatTableIntegers('tblPackingReport');
                computeAndInsertFloorTotals();
                onTotalWIPModal();
            },
            error: function() {
                alert('Error fetching data for SO: ' + sono);
            }
        });
    }

    // Trigger packing search from Sewing Sizes tab and switch to Packing tab
    function onSearchPackingFromSewing() {
        var sono = document.getElementById('searchPackingFromSewing').value.trim();
        if (sono === '') {
            alert('Please enter a Sales Order number');
            return;
        }
        var pFLOOR = document.getElementById('optFLOOR1').value || '';
        $.ajax({
            type: 'POST',
            url: 'ajaxViewMasterReport.php',
            data: {
                opid: 5,
                searchSONUM: sono,
                pFLOOR: pFLOOR
            },
            success: function(html) {
                // fill packing table and compute totals
                $('#tblPackingReportBody').html(html);
                formatTableIntegers('tblPackingReport');
                computeAndInsertFloorTotals();
                onTotalWIPModal();
                // switch to Packing tab
                var btn = document.querySelector("button.tablink[onclick*='TABAG']");
                if (btn) {
                    openCity({
                        currentTarget: btn
                    }, 'TABAG');
                } else {
                    // as fallback, show container
                    document.getElementById('TABAG').style.display = 'block';
                }
            },
            error: function() {
                alert('Error fetching packing data for SO: ' + sono);
            }
        });
    }

    // Search PAD Sewing Sizes Report by SO (ignores date range)
    function onSewingPadSearch() {
        var sono = document.getElementById('searchSewingPadSO').value.trim();
        if (sono === '') {
            alert('Please enter a Sales Order number');
            return;
        }
        var pFLOOR = document.getElementById("optFLOOR1S").value;
        $.ajax({
            type: 'POST',
            url: 'ajaxViewMasterReport.php',
            data: {
                opid: 6, // same opid as PAD display
                searchSONUM: sono, // backend should recognise this
                pFLOOR: pFLOOR,
            },
            success: function(html) {
                $('#tblSewingReportBody').html(html);
                formatTableIntegers('tblSewingReport');
                computeAndInsertFloorTotalsFor('tblSewingReportBody');

                var FTQTY = 0,
                    DFQTY = 0,
                    RJQTY = 0,
                    ADQTY = 0,
                    TOQTY = 0;
                $("#tblSewingReportBody tr.pITEM").each(function() {
                    FTQTY += parseInt($(this).find("td").eq(8).text()) || 0;
                    DFQTY += parseInt($(this).find("td").eq(9).text()) || 0;
                    RJQTY += parseInt($(this).find("td").eq(10).text()) || 0;
                    ADQTY += parseInt($(this).find("td").eq(11).text()) || 0;
                    TOQTY += parseInt($(this).find("td").eq(12).text()) || 0;
                });
                document.getElementById("SFTQTY").innerText = FTQTY;
                document.getElementById("SDFQTY").innerText = DFQTY;
                document.getElementById("SRJQTY").innerText = RJQTY;
                document.getElementById("SADQTY").innerText = ADQTY;
                document.getElementById("STOQTY").innerText = TOQTY;
            },
            error: function() {
                alert("Error fetching data for SO: " + sono);
            }
        });
    }

    // Search PAD Sewing Sizes Report by SO (ignores date range)
    function onPADSearch() {
        var sono = document.getElementById('searchPADSO').value.trim();
        if (sono === '') {
            alert('Please enter a Sales Order number');
            return;
        }
        var pFLOOR = document.getElementById("optFLOOR1S").value;
        $.ajax({
            type: 'POST',
            url: 'ajaxViewMasterReport.php',
            data: {
                opid: 6, // PAD report opid
                searchSONUM: sono, // backend will use this to ignore date range
                pFLOOR: pFLOOR
            },
            success: function(html) {
                $('#tblSewingReportBody').html(html);
                formatTableIntegers('tblSewingReport');
                computeAndInsertFloorTotalsFor('tblSewingReportBody');
                // recalc grand totals
                var FTQTY = 0,
                    DFQTY = 0,
                    RJQTY = 0,
                    ADQTY = 0,
                    TOQTY = 0;
                $("#tblSewingReportBody tr.pITEM").each(function() {
                    FTQTY += parseInt($(this).find("td").eq(8).text()) || 0;
                    DFQTY += parseInt($(this).find("td").eq(9).text()) || 0;
                    RJQTY += parseInt($(this).find("td").eq(10).text()) || 0;
                    ADQTY += parseInt($(this).find("td").eq(11).text()) || 0;
                    TOQTY += parseInt($(this).find("td").eq(12).text()) || 0;
                });
                document.getElementById("SFTQTY").innerText = FTQTY;
                document.getElementById("SDFQTY").innerText = DFQTY;
                document.getElementById("SRJQTY").innerText = RJQTY;
                document.getElementById("SADQTY").innerText = ADQTY;
                document.getElementById("STOQTY").innerText = TOQTY;
            },
            error: function() {
                alert("Error fetching data for SO: " + sono);
            }
        });
    }

    // Search Packing Sizes Report by SO (ignores date range)
    function onPackingSearch() {
        var sono = document.getElementById('searchPackingSO').value.trim();
        if (sono === '') {
            alert('Please enter a Sales Order number');
            return;
        }
        var pFLOOR = document.getElementById("optFLOOR1").value;
        $.ajax({
            type: 'POST',
            url: 'ajaxViewMasterReport.php',
            data: {
                opid: 5, // Packing report opid
                searchSONUM: sono, // parameter for backend
                pFLOOR: pFLOOR
            },
            success: function(html) {
                $('#tblPackingReportBody').html(html);
                formatTableIntegers('tblPackingReport');
                computeAndInsertFloorTotals();
                onTotalWIPModal();
            },
            error: function() {
                alert("Error fetching data for SO: " + sono);
            }
        });
    }


    function showFilter(e, tableId, headerName) {
        e.stopPropagation();
        closeFilterMenu();
        var table = document.getElementById(tableId);
        if (!table) return;
        var colIndex = getColumnIndex(table, headerName);
        if (colIndex === -1) return;

        // Get current filters for this specific table
        var currentTableFilters = activeFiltersByTable[tableId] || {};

        var values = getUniqueColumnValues(tableId, colIndex, currentTableFilters);
        var menu = document.createElement('div');
        menu.className = 'filter-menu';
        var ul = document.createElement('ul');
        var liAll = document.createElement('li');
        liAll.innerText = 'All';
        liAll.onclick = function() {
            applyFilter(tableId, colIndex, null);
            closeFilterMenu();
        };
        ul.appendChild(liAll);
        values.forEach(function(v) {
            var li = document.createElement('li');
            li.innerText = v;
            li.onclick = function() {
                applyFilter(tableId, colIndex, v);
                closeFilterMenu();
            };
            ul.appendChild(li);
        });
        menu.appendChild(ul);
        document.body.appendChild(menu);
        var rect = e.target.getBoundingClientRect();
        menu.style.top = (rect.bottom + window.scrollY) + 'px';
        menu.style.left = (rect.left + window.scrollX) + 'px';
        currentFilterMenu = menu;
    }

    // Format numeric-looking columns in a table to nearest integer for display
    function formatTableIntegers(tableId) {
        var tbl = document.getElementById(tableId);
        if (!tbl) return;
        var headers = [];
        try {
            var thead = tbl.tHead;
            if (thead && thead.rows && thead.rows[0]) headers = thead.rows[0].cells;
        } catch (e) {
            headers = [];
        }
        var cols = [];
        for (var i = 0; i < (headers.length || 0); i++) {
            var txt = (headers[i].innerText || headers[i].textContent || '').toLowerCase();
            if (/input|output|balance|qty|qc pass|total|check|pass/.test(txt)) cols.push(i);
        }
        var tbody = tbl.tBodies[0];
        if (!tbody) return;
        for (var r = 0; r < tbody.rows.length; r++) {
            var row = tbody.rows[r];
            for (var ci = 0; ci < cols.length; ci++) {
                var cidx = cols[ci];
                var cell = row.cells[cidx];
                if (!cell) continue;
                var txt = (cell.innerText || '').replace(/,/g, '').trim();
                var v = parseFloat(txt);
                if (!isNaN(v)) cell.innerText = Math.round(v);
            }
        }
        // footer totals
        try {
            var tf = tbl.tFoot;
            if (tf && tf.rows && tf.rows.length) {
                for (var fr = 0; fr < tf.rows.length; fr++) {
                    var crow = tf.rows[fr];
                    for (var cc = 0; cc < crow.cells.length; cc++) {
                        var ctxt = (crow.cells[cc].innerText || '').replace(/,/g, '').trim();
                        var cv = parseFloat(ctxt);
                        if (!isNaN(cv)) crow.cells[cc].innerText = Math.round(cv);
                    }
                }
            }
        } catch (e) {}
    }

    function closeFilterMenu() {
        if (currentFilterMenu) {
            currentFilterMenu.parentNode.removeChild(currentFilterMenu);
            currentFilterMenu = null;
        }
    }

    function getColumnIndex(table, headerName) {
        var ths = table.getElementsByTagName('thead')[0].getElementsByTagName('tr')[0].children;
        for (var i = 0; i < ths.length; i++) {
            var txt = ths[i].innerText || ths[i].textContent;
            // normalize
            if (txt.trim().indexOf(headerName) === 0) return i;
        }
        return -1;
    }

    function getUniqueColumnValues(tableId, colIndex, tableFilters) {
        var set = {};
        var tbl = document.getElementById(tableId);
        if (!tbl) return [];
        var tbody = tbl.tBodies[0];
        if (!tbody) return [];

        for (var r = 0; r < tbody.rows.length; r++) {
            var row = tbody.rows[r];
            // Skip subtotal rows (they should never appear in filter values)
            if (row.classList && (row.classList.contains('floor-total-row') ||
                    row.classList.contains('line-total-row') ||
                    row.classList.contains('color-total-row') ||
                    row.classList.contains('sale-total-row'))) {
                continue;
            }

            // Skip rows that are already hidden by other filters on this table
            var skip = false;
            for (var fi in tableFilters) {
                if (!tableFilters.hasOwnProperty(fi)) continue;
                var idx = parseInt(fi, 10);
                if (idx === colIndex) continue; // ignore the column we are filtering now
                var ccell = row.cells[idx];
                var ctext = ccell ? ccell.innerText.trim() : '';
                if (ctext !== tableFilters[fi]) {
                    skip = true;
                    break;
                }
            }
            if (skip) continue;

            var cell = row.cells[colIndex];
            if (!cell) continue;
            var v = cell.innerText.trim();
            if (v === '') continue;
            set[v] = true;
        }
        return Object.keys(set).sort();
    }

    function applyFilter(tableId, colIndex, value) {
        var tbl = document.getElementById(tableId);
        if (!tbl) return;
        var tbody = tbl.tBodies[0];

        // Get or create filter object for this table
        if (!activeFiltersByTable[tableId]) {
            activeFiltersByTable[tableId] = {};
        }
        var tableFilters = activeFiltersByTable[tableId];

        // Set or clear the filter for this column
        if (value === null || value === undefined) {
            // Special: if user clicks "All" on the Line column, clear all filters for this table
            var lineIdx = getColumnIndex(tbl, 'Line');
            if (colIndex === lineIdx) {
                activeFiltersByTable[tableId] = {};
                tableFilters = {};
            } else {
                delete tableFilters[colIndex];
            }
        } else {
            tableFilters[colIndex] = value;
        }

        // Apply filters to rows
        for (var r = 0; r < tbody.rows.length; r++) {
            var row = tbody.rows[r];
            var visible = true;
            for (var fi in tableFilters) {
                if (!tableFilters.hasOwnProperty(fi)) continue;
                var idx = parseInt(fi, 10);
                var cell = row.cells[idx];
                var cellText = cell ? cell.innerText.trim() : '';
                if (cellText !== tableFilters[fi]) {
                    visible = false;
                    break;
                }
            }
            row.style.display = visible ? '' : 'none';
        }

        // Recalculate totals / subtotals based on table type
        if (tableId === 'tblLineWise') {
            recalcTotals(tableId);
        } else if (tableId === 'tblPackingReport') {
            computeAndInsertFloorTotals();
            onTotalWIPModal();
        } else if (tableId === 'tblSewingInputReport') {
            computeAndInsertFloorTotalsFor('tblSewingInputReportBody');
            // Recompute grand totals in footer
            var prdTot = 0,
                defTot = 0,
                rejTot = 0,
                adjTot = 0,
                totTot = 0;
            $("#tblSewingInputReportBody tr.pITEM").each(function() {
                if ($(this).is(':hidden')) return;
                prdTot += parseFloat($(this).find('td').eq(8).text()) || 0;
                defTot += parseFloat($(this).find('td').eq(9).text()) || 0;
                rejTot += parseFloat($(this).find('td').eq(10).text()) || 0;
                adjTot += parseFloat($(this).find('td').eq(11).text()) || 0;
                totTot += parseFloat($(this).find('td').eq(12).text()) || 0;
            });
            document.getElementById("SIPrdTot").innerText = prdTot;
            document.getElementById("SIDefTot").innerText = defTot;
            document.getElementById("SIRejTot").innerText = rejTot;
            document.getElementById("SIAdjTot").innerText = adjTot;
            document.getElementById("SITotTot").innerText = totTot;
        } else if (tableId === 'tblSewingReport') {
            computeAndInsertFloorTotalsFor('tblSewingReportBody');
            var FTQTY = 0,
                DFQTY = 0,
                RJQTY = 0,
                ADQTY = 0,
                TOQTY = 0;
            $("#tblSewingReportBody tr.pITEM").each(function() {
                if ($(this).is(':hidden')) return;
                FTQTY += parseFloat($(this).find('td').eq(8).text()) || 0;
                DFQTY += parseFloat($(this).find('td').eq(9).text()) || 0;
                RJQTY += parseFloat($(this).find('td').eq(10).text()) || 0;
                ADQTY += parseFloat($(this).find('td').eq(11).text()) || 0;
                TOQTY += parseFloat($(this).find('td').eq(12).text()) || 0;
            });
            document.getElementById("SFTQTY").innerText = FTQTY;
            document.getElementById("SDFQTY").innerText = DFQTY;
            document.getElementById("SRJQTY").innerText = RJQTY;
            document.getElementById("SADQTY").innerText = ADQTY;
            document.getElementById("STOQTY").innerText = TOQTY;
        } else {
            recalcTotals(tableId);
        }
    }

    document.addEventListener('click', function() {
        closeFilterMenu();
    });

    function recalcTotals(tableId) {
        var tbl = document.getElementById(tableId);
        if (!tbl) return;
        var tbody = tbl.tBodies[0];
        if (!tbody) return;
        var sum1 = 0;
        var sum2 = 0;
        for (var r = 0; r < tbody.rows.length; r++) {
            var row = tbody.rows[r];
            if (row.style.display === 'none') continue;
            if (tableId === 'tblInput') {
                var v1 = parseFloat((row.cells[5] && row.cells[5].innerText.replace(/,/g, '')) || 0) || 0;
                var v2 = parseFloat((row.cells[6] && row.cells[6].innerText.replace(/,/g, '')) || 0) || 0;
                sum1 += v1;
                sum2 += v2;
            } else if (tableId === 'tblOutput') {
                var v = parseFloat((row.cells[4] && row.cells[4].innerText.replace(/,/g, '')) || 0) || 0;
                sum1 += v;
            } else if (tableId === 'tblPadOutput') {
                var v = parseFloat((row.cells[4] && row.cells[4].innerText.replace(/,/g, '')) || 0) || 0;
                sum1 += v;
            }
        }
        // handle Sewing: All details (tblLineWise) - update footer based on visible rows
        if (tableId === 'tblLineWise') {
            var grandInput = 0,
                grandSewPass = 0,
                grandSewRej = 0,
                grandSewBal = 0,
                grandPadPass = 0,
                grandPadRej = 0,
                grandPadBal = 0;
            for (var i = 0; i < tbody.rows.length; i++) {
                var row = tbody.rows[i];
                if (row.style.display === 'none') continue;
                // skip subtotal rows if any
                if (row.classList && (row.classList.contains('floor-total-row') || row.classList.contains('line-total-row') || row.classList.contains('color-total-row') || row.classList.contains('sale-total-row'))) continue;
                // columns (0-based): 7=Input QTY,8=Sew QC Pass,9=Sew Rej QTY,10=Sew Balance QTY,11=PAD QC Pass,12=PAD Rej QTY,13=PAD Balance QTY
                var vIn = parseFloat((row.cells[7] && row.cells[7].innerText.replace(/,/g, '')) || 0) || 0;
                var vSP = parseFloat((row.cells[8] && row.cells[8].innerText.replace(/,/g, '')) || 0) || 0;
                var vSR = parseFloat((row.cells[9] && row.cells[9].innerText.replace(/,/g, '')) || 0) || 0;
                var vSB = parseFloat((row.cells[10] && row.cells[10].innerText.replace(/,/g, '')) || 0) || 0;
                var vPP = parseFloat((row.cells[11] && row.cells[11].innerText.replace(/,/g, '')) || 0) || 0;
                var vPR = parseFloat((row.cells[12] && row.cells[12].innerText.replace(/,/g, '')) || 0) || 0;
                var vPB = parseFloat((row.cells[13] && row.cells[13].innerText.replace(/,/g, '')) || 0) || 0;
                grandInput += vIn;
                grandSewPass += vSP;
                grandSewRej += vSR;
                grandSewBal += vSB;
                grandPadPass += vPP;
                grandPadRej += vPR;
                grandPadBal += vPB;
            }
            var elIn = document.getElementById('grandInputQty');
            var elSP = document.getElementById('grandSewQCPass');
            var elSR = document.getElementById('grandSewRejQty');
            var elSB = document.getElementById('grandSewBalanceQty');
            var elPP = document.getElementById('grandPadQCPass');
            var elPR = document.getElementById('grandPadRejQty');
            var elPB = document.getElementById('grandPadBalanceQty');
            if (elIn) elIn.innerText = Math.round(grandInput);
            if (elSP) elSP.innerText = Math.round(grandSewPass);
            if (elSR) elSR.innerText = Math.round(grandSewRej);
            if (elSB) elSB.innerText = Math.round(grandSewBal);
            if (elPP) elPP.innerText = Math.round(grandPadPass);
            if (elPR) elPR.innerText = Math.round(grandPadRej);
            if (elPB) elPB.innerText = Math.round(grandPadBal);
            return; // done
        }
        if (tableId === 'tblInput') {
            var el1 = document.getElementById('totalInputQtyPart');
            var el2 = document.getElementById('totalInputQtyPc');
            if (el1) el1.innerText = Math.round(sum1);
            if (el2) el2.innerText = Math.round(sum2);
        } else if (tableId === 'tblOutput') {
            var el = document.getElementById('totalOutputQtyPc');
            if (el) el.innerText = Math.round(sum1);
        } else if (tableId === 'tblPadOutput') {
            var el = document.getElementById('totalPadOutputQtyPc');
            if (el) el.innerText = Math.round(sum1);
        }
    }

    // compute and insert per-floor subtotal rows into packing table
    function computeAndInsertFloorTotals() {
        var tbody = document.getElementById('tblPackingReportBody');
        if (!tbody) return;

        // remove old subtotal rows (line, floor, color, sale)
        var oldTotals = tbody.querySelectorAll('tr.floor-total-row, tr.line-total-row, tr.color-total-row, tr.sale-total-row');
        oldTotals.forEach(function(r) {
            r.parentNode.removeChild(r);
        });

        var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
        var floorOrder = [];
        var sums = {}; // floor -> {f,d,r,a,t, lastRow}
        var floorSales = {}; // floor -> { order: [sono...], sales: { sono: { colors: {}, orderColors: [], f,d,r,a,t,lastRow } } }

        rows.forEach(function(row) {
            if (row.classList && row.classList.contains('floor-total-row')) return;
            if (row.style.display === 'none') return; // only visible rows
            var cells = row.cells;
            if (!cells || cells.length < 13) return;
            var floor = (cells[1].innerText || '').trim();
            if (!sums[floor]) {
                sums[floor] = {
                    f: 0,
                    d: 0,
                    r: 0,
                    a: 0,
                    t: 0,
                    lastRow: row
                };
                floorOrder.push(floor);
            }
            // collect per-floor sales->color sums for packing subtotals
            var sono = (cells[2] && (cells[2].innerText || '') || '').trim();
            var color = (cells[5] && (cells[5].innerText || '') || '').trim();
            if (!floorSales[floor]) floorSales[floor] = {
                order: [],
                sales: {}
            };
            if (!floorSales[floor].sales[sono]) {
                floorSales[floor].sales[sono] = {
                    colors: {},
                    orderColors: [],
                    f: 0,
                    d: 0,
                    r: 0,
                    a: 0,
                    t: 0,
                    lastRow: row
                };
                floorSales[floor].order.push(sono);
            }
            if (!floorSales[floor].sales[sono].colors[color]) {
                floorSales[floor].sales[sono].colors[color] = {
                    f: 0,
                    d: 0,
                    r: 0,
                    a: 0,
                    t: 0,
                    lastRow: row
                };
                floorSales[floor].sales[sono].orderColors.push(color);
            }
            // QC PASS index 8, DEF 9, REJ 10, ADJ 11, TOT 12
            function parseNum(c) {
                if (!c) return 0;
                var txt = (c.innerText || '').replace(/,/g, '').trim();
                var v = parseFloat(txt);
                return isNaN(v) ? 0 : v;
            }
            var vF = parseNum(cells[8]);
            var vD = parseNum(cells[9]);
            var vR = parseNum(cells[10]);
            var vA = parseNum(cells[11]);
            var vT = parseNum(cells[12]);
            sums[floor].f += vF;
            sums[floor].d += vD;
            sums[floor].r += vR;
            sums[floor].a += vA;
            sums[floor].t += vT;
            sums[floor].lastRow = row;
            // add to floorSales per sono/color
            var sObj = floorSales[floor].sales[sono];
            var cObj = sObj.colors[color];
            cObj.f += vF;
            cObj.d += vD;
            cObj.r += vR;
            cObj.a += vA;
            cObj.t += vT;
            cObj.lastRow = row;
            sObj.f += vF;
            sObj.d += vD;
            sObj.r += vR;
            sObj.a += vA;
            sObj.t += vT;
            sObj.lastRow = row;
        });

        // insert subtotal rows after each floor's last row, preserving order
        floorOrder.forEach(function(floor) {
            var s = sums[floor];
            if (!s) return;
            // before inserting the floor total, insert per-SONO color totals and SONO totals
            var salesData = floorSales[floor] || {
                order: []
            };
            var lastInsertedSaleNode = null;
            salesData.order.forEach(function(sono) {
                var saleObj = salesData.sales[sono];
                if (!saleObj) return;
                // insert color subtotal rows for this sales order
                saleObj.orderColors.forEach(function(col) {
                    var cs = saleObj.colors[col];
                    if (!cs) return;
                    var trc = document.createElement('tr');
                    trc.className = 'color-total-row';
                    var td0c = document.createElement('td');
                    td0c.style.display = 'none';
                    td0c.innerText = '-';
                    trc.appendChild(td0c);
                    var tdLabelc = document.createElement('td');
                    tdLabelc.colSpan = 7;
                    tdLabelc.className = 'color-label';
                    tdLabelc.innerHTML = 'Total of Color ' + col + ' :';
                    trc.appendChild(tdLabelc);

                    function makeNumCellC(v) {
                        var td = document.createElement('td');
                        td.innerText = Math.round(v);
                        td.style.fontWeight = 'bold';
                        return td;
                    }
                    trc.appendChild(makeNumCellC(cs.f));
                    trc.appendChild(makeNumCellC(cs.d));
                    trc.appendChild(makeNumCellC(cs.r));
                    trc.appendChild(makeNumCellC(cs.a));
                    trc.appendChild(makeNumCellC(cs.t));
                    var refc = cs.lastRow;
                    if (refc && refc.parentNode) {
                        if (refc.nextSibling) refc.parentNode.insertBefore(trc, refc.nextSibling);
                        else refc.parentNode.appendChild(trc);
                    } else {
                        tbody.appendChild(trc);
                    }
                });

                // insert sales-order subtotal row
                var trs = document.createElement('tr');
                trs.className = 'sale-total-row';
                var td0s = document.createElement('td');
                td0s.style.display = 'none';
                td0s.innerText = '-';
                trs.appendChild(td0s);
                var tdLabels = document.createElement('td');
                tdLabels.colSpan = 7;
                tdLabels.className = 'sale-label';
                tdLabels.innerHTML = 'Total of Sales Order ' + sono + ' :';
                trs.appendChild(tdLabels);

                function makeNumCellS(v) {
                    var td = document.createElement('td');
                    td.innerText = Math.round(v);
                    td.style.fontWeight = 'bold';
                    return td;
                }
                trs.appendChild(makeNumCellS(saleObj.f));
                trs.appendChild(makeNumCellS(saleObj.d));
                trs.appendChild(makeNumCellS(saleObj.r));
                trs.appendChild(makeNumCellS(saleObj.a));
                trs.appendChild(makeNumCellS(saleObj.t));
                var refS = saleObj.lastRow;
                if (refS && refS.parentNode) {
                    var insertPosS = refS.nextSibling;
                    while (insertPosS && insertPosS.classList && (insertPosS.classList.contains('color-total-row') || insertPosS.classList.contains('sale-total-row'))) insertPosS = insertPosS.nextSibling;
                    if (insertPosS) refS.parentNode.insertBefore(trs, insertPosS);
                    else refS.parentNode.appendChild(trs);
                } else {
                    tbody.appendChild(trs);
                }
                // remember last inserted sale subtotal node for this floor
                lastInsertedSaleNode = trs;
            });

            var tr = document.createElement('tr');
            tr.className = 'floor-total-row';

            // hidden placeholder cell (matches original hidden first column)
            var td0 = document.createElement('td');
            td0.style.display = 'none';
            td0.innerText = '-';
            tr.appendChild(td0);

            // label cell spanning columns 1..7 (FLOOR .. SIZE)
            var tdLabel = document.createElement('td');
            tdLabel.colSpan = 7;
            tdLabel.className = 'floor-label';
            tdLabel.innerHTML = 'Total of ' + floor + ' :';
            tr.appendChild(tdLabel);

            // numeric cells for PRD, DEF, REJ, ADJ, TOT
            function makeNumCell(v) {
                var td = document.createElement('td');
                td.innerText = Math.round(v);
                td.style.fontWeight = 'bold';
                return td;
            }
            tr.appendChild(makeNumCell(s.f));
            tr.appendChild(makeNumCell(s.d));
            tr.appendChild(makeNumCell(s.r));
            tr.appendChild(makeNumCell(s.a));
            tr.appendChild(makeNumCell(s.t));

            // insert floor total after last inserted sales-order subtotal when available
            var ref = lastInsertedSaleNode && lastInsertedSaleNode.parentNode ? lastInsertedSaleNode : s.lastRow;
            if (ref && ref.parentNode) {
                if (ref.nextSibling) ref.parentNode.insertBefore(tr, ref.nextSibling);
                else ref.parentNode.appendChild(tr);
            } else {
                tbody.appendChild(tr);
            }
        });
    }

    function computeAndInsertFloorTotalsFor(tbodyId) {
        var tbody = document.getElementById(tbodyId);
        if (!tbody) return;

        var oldTotals = tbody.querySelectorAll('tr.floor-total-row, tr.line-total-row, tr.color-total-row, tr.sale-total-row');
        oldTotals.forEach(function(r) {
            r.parentNode.removeChild(r);
        });

        var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
        var floorOrder = [];
        var floorSums = {};
        var lineSums = {};
        var lineColors = {}; // rawLine -> { order: [color1,color2], colors: {color -> sums} }
        var lineSales = {}; // rawLine -> { order: [sono1,...], sales: { sono: { colors: {color: sums}, orderColors: [] , f,d,r,a,t,lastRow } } }

        rows.forEach(function(row) {
            if (row.classList && (row.classList.contains('floor-total-row') || row.classList.contains('line-total-row'))) return;
            if (row.style.display === 'none') return;
            var cells = row.cells;
            if (!cells || cells.length < 13) return;

            var rawLine = (cells[1].innerText || '').trim();

            /* REMOVE L- */
            var line = rawLine.toUpperCase().replace('L-', '').trim();

            var floorKey = 'UNKNOWN';

            var FLOOR_01 = ['01', '02', '02B', '03', '04', '04B', '05', '06', '06B'];
            var FLOOR_02 = ['07', '08', '08B', '09', '10', '10B', '11', '12', '12B'];
            var FLOOR_03 = ['13', '14', '14B', '15', '16', '16B', '17', '18', '18B'];

            if (FLOOR_01.includes(line)) {

                floorKey = 'FLOOR-01';

            } else if (FLOOR_02.includes(line)) {

                floorKey = 'FLOOR-02';

            } else if (FLOOR_03.includes(line)) {

                floorKey = 'FLOOR-03';

            } else {

                floorKey = 'UNKNOWN';
            }

            if (!floorSums[floorKey]) {
                floorSums[floorKey] = {
                    f: 0,
                    d: 0,
                    r: 0,
                    a: 0,
                    t: 0,
                    lastRow: row,
                    lines: []
                };
                floorOrder.push(floorKey);
            }
            if (floorSums[floorKey].lines.indexOf(rawLine) === -1) floorSums[floorKey].lines.push(rawLine);

            if (!lineSums[rawLine]) {
                lineSums[rawLine] = {
                    f: 0,
                    d: 0,
                    r: 0,
                    a: 0,
                    t: 0,
                    lastRow: row
                };
            }

            // track color sums per line and per sales-order
            var salesText = (cells[2] && (cells[2].innerText || '') || '').trim();
            var colorText = (cells[5] && (cells[5].innerText || '') || '').trim();
            if (!lineColors[rawLine]) {
                lineColors[rawLine] = {
                    order: [],
                    colors: {}
                };
            }
            if (!lineColors[rawLine].colors[colorText]) {
                lineColors[rawLine].colors[colorText] = {
                    f: 0,
                    d: 0,
                    r: 0,
                    a: 0,
                    t: 0,
                    lastRow: row
                };
                lineColors[rawLine].order.push(colorText);
            }
            if (!lineSales[rawLine]) {
                lineSales[rawLine] = {
                    order: [],
                    sales: {}
                };
            }
            if (!lineSales[rawLine].sales[salesText]) {
                lineSales[rawLine].sales[salesText] = {
                    colors: {},
                    orderColors: [],
                    f: 0,
                    d: 0,
                    r: 0,
                    a: 0,
                    t: 0,
                    lastRow: row
                };
                lineSales[rawLine].order.push(salesText);
            }
            if (!lineSales[rawLine].sales[salesText].colors[colorText]) {
                lineSales[rawLine].sales[salesText].colors[colorText] = {
                    f: 0,
                    d: 0,
                    r: 0,
                    a: 0,
                    t: 0,
                    lastRow: row
                };
                lineSales[rawLine].sales[salesText].orderColors.push(colorText);
            }

            function parseNum(c) {
                if (!c) return 0;
                var txt = (c.innerText || '').replace(/,/g, '').trim();
                var v = parseFloat(txt);
                return isNaN(v) ? 0 : v;
            }

            var vF = parseNum(cells[8]);
            var vD = parseNum(cells[9]);
            var vR = parseNum(cells[10]);
            var vA = parseNum(cells[11]);
            var vT = parseNum(cells[12]);

            lineSums[rawLine].f += vF;
            lineSums[rawLine].d += vD;
            lineSums[rawLine].r += vR;
            lineSums[rawLine].a += vA;
            lineSums[rawLine].t += vT;
            lineSums[rawLine].lastRow = row;

            // add to color sums and sales-order color sums
            var csum = lineColors[rawLine].colors[colorText];
            csum.f += vF;
            csum.d += vD;
            csum.r += vR;
            csum.a += vA;
            csum.t += vT;
            csum.lastRow = row;
            var saleObj = lineSales[rawLine].sales[salesText];
            var ssum = saleObj.colors[colorText];
            ssum.f += vF;
            ssum.d += vD;
            ssum.r += vR;
            ssum.a += vA;
            ssum.t += vT;
            ssum.lastRow = row;
            saleObj.f += vF;
            saleObj.d += vD;
            saleObj.r += vR;
            saleObj.a += vA;
            saleObj.t += vT;
            saleObj.lastRow = row;

            floorSums[floorKey].f += vF;
            floorSums[floorKey].d += vD;
            floorSums[floorKey].r += vR;
            floorSums[floorKey].a += vA;
            floorSums[floorKey].t += vT;
            floorSums[floorKey].lastRow = row;
        });

        // insert line subtotal rows per each line (in the order encountered within each floor)
        floorOrder.forEach(function(floor) {
            var lines = floorSums[floor].lines || [];
            lines.forEach(function(rawLine) {
                // insert color subtotal rows grouped by sales-order, then sales-order subtotal
                var salesData = lineSales[rawLine] || {
                    order: []
                };
                salesData.order.forEach(function(sono) {
                    var saleObj = salesData.sales[sono];
                    if (!saleObj) return;
                    var lastInsertedColor = null;
                    // insert color subtotal rows for this sales order in its color order
                    saleObj.orderColors.forEach(function(col) {
                        var cs = saleObj.colors[col];
                        if (!cs) return;
                        var trc = document.createElement('tr');
                        trc.className = 'color-total-row';

                        var td0c = document.createElement('td');
                        td0c.style.display = 'none';
                        td0c.innerText = '-';
                        trc.appendChild(td0c);
                        var tdLabelc = document.createElement('td');
                        tdLabelc.colSpan = 7;
                        tdLabelc.className = 'color-label';
                        tdLabelc.innerHTML = 'Total of Color ' + col + ' :';
                        trc.appendChild(tdLabelc);

                        function makeNumCellC(v) {
                            var td = document.createElement('td');
                            td.innerText = Math.round(v);
                            td.style.fontWeight = 'bold';
                            return td;
                        }
                        trc.appendChild(makeNumCellC(cs.f));
                        trc.appendChild(makeNumCellC(cs.d));
                        trc.appendChild(makeNumCellC(cs.r));
                        trc.appendChild(makeNumCellC(cs.a));
                        trc.appendChild(makeNumCellC(cs.t));
                        var refc = cs.lastRow;
                        if (refc && refc.parentNode) {
                            if (refc.nextSibling) refc.parentNode.insertBefore(trc, refc.nextSibling);
                            else refc.parentNode.appendChild(trc);
                        } else {
                            tbody.appendChild(trc);
                        }
                        lastInsertedColor = trc;
                    });

                    // insert sales-order subtotal row after its colors (or after last data row if no colors inserted)
                    var trs = document.createElement('tr');
                    trs.className = 'sale-total-row';
                    var td0s = document.createElement('td');
                    td0s.style.display = 'none';
                    td0s.innerText = '-';
                    trs.appendChild(td0s);
                    var tdLabels = document.createElement('td');
                    tdLabels.colSpan = 7;
                    tdLabels.className = 'sale-label';
                    tdLabels.innerHTML = 'Total of Sales Order ' + sono + ' :';
                    trs.appendChild(tdLabels);

                    function makeNumCellS(v) {
                        var td = document.createElement('td');
                        td.innerText = Math.round(v);
                        td.style.fontWeight = 'bold';
                        return td;
                    }
                    trs.appendChild(makeNumCellS(saleObj.f));
                    trs.appendChild(makeNumCellS(saleObj.d));
                    trs.appendChild(makeNumCellS(saleObj.r));
                    trs.appendChild(makeNumCellS(saleObj.a));
                    trs.appendChild(makeNumCellS(saleObj.t));
                    if (lastInsertedColor && lastInsertedColor.parentNode) {
                        var next = lastInsertedColor.nextSibling;
                        if (next) lastInsertedColor.parentNode.insertBefore(trs, next);
                        else lastInsertedColor.parentNode.appendChild(trs);
                    } else {
                        var refS = saleObj.lastRow;
                        if (refS && refS.parentNode) {
                            var insertPosS = refS.nextSibling;
                            while (insertPosS && insertPosS.classList && (insertPosS.classList.contains('color-total-row') || insertPosS.classList.contains('sale-total-row'))) insertPosS = insertPosS.nextSibling;
                            if (insertPosS) refS.parentNode.insertBefore(trs, insertPosS);
                            else refS.parentNode.appendChild(trs);
                        } else {
                            tbody.appendChild(trs);
                        }
                    }
                });

                // then insert line subtotal row
                var s = lineSums[rawLine];
                if (!s) return;
                var tr = document.createElement('tr');
                tr.className = 'line-total-row';

                var td0 = document.createElement('td');
                td0.style.display = 'none';
                td0.innerText = '-';
                tr.appendChild(td0);
                var tdLabel = document.createElement('td');
                tdLabel.colSpan = 7;
                tdLabel.className = 'line-label';
                tdLabel.innerHTML = 'Total of ' + rawLine + ' :';
                tr.appendChild(tdLabel);

                function makeNumCell(v) {
                    var td = document.createElement('td');
                    td.innerText = Math.round(v);
                    td.style.fontWeight = 'bold';
                    return td;
                }
                tr.appendChild(makeNumCell(s.f));
                tr.appendChild(makeNumCell(s.d));
                tr.appendChild(makeNumCell(s.r));
                tr.appendChild(makeNumCell(s.a));
                tr.appendChild(makeNumCell(s.t));
                var ref = s.lastRow;
                if (ref && ref.parentNode) {
                    // insert after any color-total-row just added after ref
                    var insertPos = ref.nextSibling;
                    while (insertPos && insertPos.classList && (insertPos.classList.contains('color-total-row') || insertPos.classList.contains('sale-total-row'))) insertPos = insertPos.nextSibling;
                    if (insertPos) ref.parentNode.insertBefore(tr, insertPos);
                    else ref.parentNode.appendChild(tr);
                } else {
                    tbody.appendChild(tr);
                }
            });

            // after inserting line subtotals for this floor, insert floor subtotal
            var fs = floorSums[floor];
            if (!fs) return;
            var trf = document.createElement('tr');
            trf.className = 'floor-total-row';
            var td0f = document.createElement('td');
            td0f.style.display = 'none';
            td0f.innerText = '-';
            trf.appendChild(td0f);
            var tdLabelf = document.createElement('td');
            tdLabelf.colSpan = 7;
            tdLabelf.className = 'floor-label';
            tdLabelf.innerHTML = 'Total of ' + floor + ' :';
            trf.appendChild(tdLabelf);

            function makeNumCellF(v) {
                var td = document.createElement('td');
                td.innerText = Math.round(v);
                td.style.fontWeight = 'bold';
                return td;
            }
            trf.appendChild(makeNumCellF(fs.f));
            trf.appendChild(makeNumCellF(fs.d));
            trf.appendChild(makeNumCellF(fs.r));
            trf.appendChild(makeNumCellF(fs.a));
            trf.appendChild(makeNumCellF(fs.t));

            var refF = fs.lastRow;
            if (refF && refF.parentNode) {
                // place after last data row for floor; advance past any color/line subtotal rows that were inserted after refF
                var insertPos = refF.nextSibling;
                while (insertPos && insertPos.classList && (insertPos.classList.contains('line-total-row') || insertPos.classList.contains('color-total-row') || insertPos.classList.contains('sale-total-row'))) insertPos = insertPos.nextSibling;
                if (insertPos) refF.parentNode.insertBefore(trf, insertPos);
                else refF.parentNode.appendChild(trf);
            } else {
                tbody.appendChild(trf);
            }
        });
    }

    // Sewing Input Sizes Report (opid=7)
    function onSewingInputDisplay() {
        var opid = 7;
        pFLOOR = document.getElementById("optFLOOR1SI").value;
        var pfDate = document.getElementById('sifDate').value;
        var ptDate = document.getElementById('sitDate').value;
        $.ajax({
            type: 'POST',
            url: 'ajaxViewMasterReport.php',
            data: {
                opid: opid,
                pFLOOR: pFLOOR,
                pfDate: pfDate,
                ptDate: ptDate
            },
            success: function(html) {
                $('#tblSewingInputReportBody').html(html);
                formatTableIntegers('tblSewingInputReport');
                computeAndInsertFloorTotalsFor('tblSewingInputReportBody');

                // compute grand totals
                var prdTot = 0,
                    defTot = 0,
                    rejTot = 0,
                    adjTot = 0,
                    totTot = 0;
                $("#tblSewingInputReportBody tr.pITEM").each(function() {
                    var prd = parseFloat($(this).find("td").eq(8).text()) || 0;
                    var def = parseFloat($(this).find("td").eq(9).text()) || 0;
                    var rej = parseFloat($(this).find("td").eq(10).text()) || 0;
                    var adj = parseFloat($(this).find("td").eq(11).text()) || 0;
                    var tot = parseFloat($(this).find("td").eq(12).text()) || 0;
                    prdTot += prd;
                    defTot += def;
                    rejTot += rej;
                    adjTot += adj;
                    totTot += tot;
                });
                document.getElementById("SIPrdTot").innerText = prdTot;
                document.getElementById("SIDefTot").innerText = defTot;
                document.getElementById("SIRejTot").innerText = rejTot;
                document.getElementById("SIAdjTot").innerText = adjTot;
                document.getElementById("SITotTot").innerText = totTot;
            }
        });
    }

    // Prepare download hidden fields for Sewing Input report
    function prepareSewingInputDownload(type) {
        var pf = document.getElementById('sifDate');
        var pt = document.getElementById('sitDate');
        var floor = document.getElementById('optFLOOR1SI');

        var pfVal = pf ? pf.value : '';
        var ptVal = pt ? pt.value : '';
        var floorVal = floor ? floor.value : '';

        if (!pfVal) pfVal = new Date().toISOString().slice(0, 10);

        document.getElementById('downloadSewingInputPfDate').value = pfVal;
        document.getElementById('downloadSewingInputPtDate').value = ptVal;
        document.getElementById('downloadSewingInputFloor').value = floorVal;
        var searchEl = document.getElementById('searchSewingInputSO') || document.getElementById('myInputSewingInput');
        var searchVal = searchEl ? (searchEl.value || '') : '';
        var elSearch = document.getElementById('downloadSewingInputSearch');
        if (elSearch) elSearch.value = searchVal;

        return true;
    }

    function onSewingDisplay() {
        var opid = 6;
        pFLOOR = document.getElementById("optFLOOR1S").value;
        var pfDate = document.getElementById('spfDate').value;
        var ptDate = document.getElementById('sptDate').value;
        $.ajax({
            type: 'POST',
            url: 'ajaxViewMasterReport.php',
            data: {
                opid: opid,
                pFLOOR: pFLOOR,
                pfDate: pfDate,
                ptDate: ptDate
            },
            success: function(html) {
                $('#tblSewingReportBody').html(html);
                formatTableIntegers('tblSewingReport');
                computeAndInsertFloorTotalsFor('tblSewingReportBody');

                // compute grand totals for sewing table
                var FTQTY = 0,
                    DFQTY = 0,
                    RJQTY = 0,
                    ADQTY = 0,
                    TOQTY = 0;
                $("#tblSewingReportBody tr.pITEM").each(function() {
                    var lvFTQTY = parseInt($(this).find("td").eq(8).text()) || 0;
                    var lvDFQTY = parseInt($(this).find("td").eq(9).text()) || 0;
                    var lvRJQTY = parseInt($(this).find("td").eq(10).text()) || 0;
                    var lvADQTY = parseInt($(this).find("td").eq(11).text()) || 0;
                    var lvTOQTY = parseInt($(this).find("td").eq(12).text()) || 0;
                    FTQTY += lvFTQTY;
                    DFQTY += lvDFQTY;
                    RJQTY += lvRJQTY;
                    ADQTY += lvADQTY;
                    TOQTY += lvTOQTY;
                });
                document.getElementById("SFTQTY").innerText = FTQTY;
                document.getElementById("SDFQTY").innerText = DFQTY;
                document.getElementById("SRJQTY").innerText = RJQTY;
                document.getElementById("SADQTY").innerText = ADQTY;
                document.getElementById("STOQTY").innerText = TOQTY;
            }
        });
    }

    // Prepare hidden date for Packing Sizes Report download forms
    function preparePackingDownload(type) {
        var pf = document.getElementById('pfDate');
        var pt = document.getElementById('ptDate');
        var floor = document.getElementById('optFLOOR1');

        var pfVal = '';
        var ptVal = '';
        var floorVal = '';

        if (pf && pf.value) pfVal = pf.value;
        if (pt && pt.value) ptVal = pt.value;
        if (floor && floor.value) floorVal = floor.value;

        // fallback to today for pfDate if empty
        if (!pfVal) pfVal = (new Date()).toISOString().slice(0, 10);

        var elPf = document.getElementById('downloadPackingPfDate');
        var elPt = document.getElementById('downloadPackingPtDate');
        var elFloor = document.getElementById('downloadPackingFloor');

        var elPfPdf = document.getElementById('downloadPackingPfDatePdf');
        var elPtPdf = document.getElementById('downloadPackingPtDatePdf');
        var elFloorPdf = document.getElementById('downloadPackingFloorPdf');

        if (elPf) elPf.value = pfVal;
        if (elPt) elPt.value = ptVal;
        if (elFloor) elFloor.value = floorVal;

        var searchEl = document.getElementById('myInputPacking') || document.getElementById('searchPackingFromSewing') || document.getElementById('searchPackingSO');
        var searchVal = searchEl ? (searchEl.value || '') : '';
        var elSearch = document.getElementById('downloadPackingSearch');
        if (elSearch) elSearch.value = searchVal;

        if (elPfPdf) elPfPdf.value = pfVal;
        if (elPtPdf) elPtPdf.value = ptVal;
        if (elFloorPdf) elFloorPdf.value = floorVal;

        return true;
    }

    // Prepare hidden date for PAD Sewing Sizes Report download form
    function prepareSewingDownload(type) {
        var pf = document.getElementById('spfDate');
        var pt = document.getElementById('sptDate');
        var floor = document.getElementById('optFLOOR1S');

        var pfVal = '';
        var ptVal = '';
        var floorVal = '';

        if (pf && pf.value) pfVal = pf.value;
        if (pt && pt.value) ptVal = pt.value;
        if (floor && floor.value) floorVal = floor.value;

        if (!pfVal) pfVal = (new Date()).toISOString().slice(0, 10);

        var elPf = document.getElementById('downloadSewingPfDate');
        var elPt = document.getElementById('downloadSewingPtDate');
        var elFloor = document.getElementById('downloadSewingFloor');

        if (elPf) elPf.value = pfVal;
        if (elPt) elPt.value = ptVal;
        if (elFloor) elFloor.value = floorVal;

        // also set search fields so server can filter the download to visible rows
        var searchEl = document.getElementById('searchPADSO') || document.getElementById('myInputSewing');
        var searchVal = searchEl ? (searchEl.value || '') : '';
        var elSearch = document.getElementById('downloadSewingSearch');
        var elSearchAlt = document.getElementById('downloadSewingSearchAlt');
        if (elSearch) elSearch.value = searchVal;
        if (elSearchAlt) elSearchAlt.value = searchVal;

        return true;
    }

    // Export visible rows of a table to CSV and download (only visible rows, excludes subtotal rows)
    function exportVisibleTableToCSV(tableId, filename) {
        var tbl = document.getElementById(tableId);
        if (!tbl) return;
        var out = [];

        // headers
        try {
            var thead = tbl.tHead;
            if (thead && thead.rows[0]) {
                var headers = [];
                for (var hi = 0; hi < thead.rows[0].cells.length; hi++) {
                    var th = thead.rows[0].cells[hi];
                    if (window.getComputedStyle(th).display === 'none') continue;
                    headers.push('"' + th.innerText.replace(/"/g, '""').trim() + '"');
                }
                out.push(headers.join(','));
            }
        } catch (e) {}

        var tbody = tbl.tBodies[0] || tbl;
        for (var r = 0; r < tbody.rows.length; r++) {
            var row = tbody.rows[r];
            if (row.style && row.style.display === 'none') continue;
            if (row.classList && (row.classList.contains('floor-total-row') || row.classList.contains('master-total-row'))) continue;
            var cols = [];
            for (var c = 0; c < row.cells.length; c++) {
                var cell = row.cells[c];
                if (window.getComputedStyle(cell).display === 'none') continue;
                var text = (cell.innerText || '').replace(/"/g, '""').trim();
                cols.push('"' + text + '"');
            }
            if (cols.length) out.push(cols.join(','));
        }

        var csv = out.join('\r\n');
        var blob = new Blob([csv], {
            type: 'text/csv;charset=utf-8;'
        });
        if (navigator.msSaveBlob) {
            navigator.msSaveBlob(blob, filename);
        } else {
            var link = document.createElement('a');
            var url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', filename);
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    }

    // Load more button handler
    $(document).on('click', '#btnLoadMoreLine', function() {
        var $btn = $(this);
        var searchVal = $('#myInput').val().trim();
        if (searchVal !== '') {
            lineWisePage++;
            // disable button while loading and show loading text
            $btn.prop('disabled', true).text('Loading More Data...');
            loadLineWise(searchVal, false);
        }
    });
</script>