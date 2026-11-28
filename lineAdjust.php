<?php
    session_start(); 
    $lineNo = $_SESSION['lineNo']; 
    $USERIDNEW = $_SESSION['USERIDNEW']; 
    $date = date('d-m-Y');
 ?>
<!DOCTYPE html>
<html>
  
<head>
    <link rel="stylesheet" type="text/css" href="css/w3.css">
     </link>
    <script type="text/javascript" src="jquery.min.js"></script>
    <script language="javascript" type="text/javascript">
         $(document).ready(function() {
            onFloorLoad(); 
            $("#tblWIP tbody").click(function(e) {
                 var $tr = $(e.target).closest('tr'),
                 rowId = ($tr).attr("id"); // Here you can capture the row id of clicked cell.
                 var Row = document.getElementById(rowId);
                 var Cells = Row.getElementsByTagName("td");
                 var pLINE = Cells[1].innerText;
                 var pSONO = Cells[2].innerText;
                 var pBYER = Cells[3].innerText;
                 var pSTYL = Cells[4].innerText;
                 var pCLOR = Cells[5].innerText;
                 var pP_PRO_TYPE = Cells[6].innerText;
                      // ======= CATEGORY DETECTION START =======
                      // Determine which production type the row belongs to.
                      // - Sewing => opid = 4 (size-wise input/output for sewing)
                      // - Finishing => opid = 6 (size-wise for finishing)
                      // - PACKING => opid = 7 (size-wise for packing)
                      var opid = 0;
                      var pCatg = $('input[name="PTYPE"]:checked').val();
                      if ( pCatg == "FINISHING"){
                          // FINISHING selected
                          opid = 6 ;
                      } else if ( pCatg == "PACKING"){
                          // PACKING selected
                          opid = 7 ;
                      } else {
                          // Default: SEWING selected
                          opid = 4 ; 
                      }
                      // ======= CATEGORY DETECTION END =======

                 $.ajax({
                    type: 'POST',
                    url: 'ajaxLineAdjust.php',
                    data: {
                        opid: opid,
                        pLINE: pLINE,
                        pSONO: pSONO,
                        pBYER: pBYER,
                        pSTYL: pSTYL,
                        pCLOR: pCLOR,
                        pP_PRO_TYPE: pP_PRO_TYPE
                    },
                    success: function(html) {
                        $('#tblWIPBodyModal').html(html);
                        document.getElementById("wipTOTAL").innerText ="";
                    }
                 });
                 
                 document.getElementById("idMCat").innerText = pCatg ;
                 document.getElementById("idMLine").innerText = pLINE ;
                 document.getElementById("idMSono").innerText = pSONO ;
                 document.getElementById("idMBuyer").innerText = pBYER ;
                 document.getElementById("idMStyle").innerText = pSTYL ;
                 document.getElementById("idMColor").innerText = pCLOR ;
                 document.getElementById("idMP_PRO_TYPE").innerText = pP_PRO_TYPE ;
                 document.getElementById('idModalWIP').style.display = 'block';
              });
          });

         function onFloorLoad(){
            var opid = 1;
                $.ajax({
                    type: 'POST',
                    url: 'ajaxLineAdjust.php',
                    data: {
                        opid: opid
                    },
                    success: function(html) {
                      document.getElementById("optFloor").innerHTML = "";
                      document.getElementById("optFloor").innerHTML = html;
                      onGetLine();
                    }
                });
          }
         function onGetLine() {
            var opid = 2;
            var FLOORNO = document.getElementById("optFloor").value;
            var lenFLOOR = FLOORNO.length;
            if (lenFLOOR > 2) {
                $.ajax({
                    type: 'POST',
                    url: 'ajaxLineAdjust.php',
                    data: {
                        opid: opid,
                        FLOORNO: FLOORNO
                    },
                    success: function(html) {
                        document.getElementById("optLine").innerHTML = "";
                        document.getElementById("optLine").innerHTML = html;
                    }
                });
            } else {
                alert("Please select floor.");
            }
          }
         // Simple HTML escape to safely inject server-returned text
         function escapeHtml(str) {
             if (str === null || str === undefined) return '';
             return String(str).replace(/&/g, '&amp;')
                               .replace(/</g, '&lt;')
                               .replace(/>/g, '&gt;')
                               .replace(/\"/g, '&quot;')
                               .replace(/'/g, '&#39;');
         }
         function onDisplayWIP(){
            // ======= DISPLAY WIP (by category) =======
            // prdty: 'SEWING' | 'FINISHING' | 'PACKING'
            var prdty =  $('input[name="PTYPE"]:checked').val();
            // opid=3 fetches the WIP master rows; the server will branch by prdty
            var opid = 3;
                var lineNo =  document.getElementById("optLine").value;
                var lenlineNo = lineNo.length;

                if (prdty == "PACKING"){
                    //implement later 
                    lineNo = document.getElementById("optFloor").value; 
                } else {
                        if (lenlineNo <= 0 ){
                            alert('Please select line No');
                            return;
                    }
                }
                $.ajax({
                        type: 'POST',
                        url: 'ajaxLineIn.php',
                        data: {
                            OPPID: 31,
                            lineNo: lineNo,
                            prdty: prdty
                        },
                        success: function(html) {
                            try {
                                var $tmp = $('<table>' + html + '</table>');
                                var rows = [];
                                $tmp.find('tr').each(function(i, r) {
                                    var $cols = $(r).find('td');
                                    if ($cols.length === 0) return; // skip non-data rows
                                    var idx = rows.length + 1;
                                    // ajaxLineIn columns: 0=count,1=SONO(button/html),2=BUYER,3=STYLE,4=COLOR,5=NOP,6=QTY,7=P_PRO_TYPE
                                    var sonoHtml = $cols.eq(1).html() ? $cols.eq(1).html().trim() : $cols.eq(1).text().trim();
                                    var buyer = $cols.eq(2).text().trim();
                                    var style = $cols.eq(3).text().trim();
                                    var color = $cols.eq(4).text().trim();
                                    var nop = $cols.eq(5).text().trim();
                                    var qty = $cols.eq(6).text().trim();
                                    var ptype = $cols.eq(7).text().trim() || '-';

                                    var lineCell = lineNo;
                                    var newRow = '<tr id="' + idx + '" class="item">'
                                              + '<td>' + idx + '</td>'
                                              + '<td>' + escapeHtml(lineCell) + '</td>'
                                              + '<td>' + (sonoHtml) + '</td>'
                                              + '<td>' + escapeHtml(buyer) + '</td>'
                                              + '<td>' + escapeHtml(style) + '</td>'
                                              + '<td>' + escapeHtml(color) + '</td>'
                                              + '<td>' + escapeHtml(ptype) + '</td>'
                                              + '<td>' + escapeHtml(nop) + '</td>'
                                              + '<td class="WIP">' + escapeHtml(qty) + '</td>'
                                              + '</tr>';
                                    rows.push(newRow);
                                });
                                $('#tblWIPBody').html(rows.join('\n'));
                                document.getElementById("wipTOTAL").innerText ="";
                                onTotalWIP();
                            } catch (e) {
                                console.error('Transform error:', e);
                                $('#tblWIPBody').html(html);
                            }
                        }
                    });
                onTotalWIP();
          }

        function onTotalWIP() {
            var WIPTOTAL = 0.0;
            $("#tblWIP tr.item").each(function() {
                var txt = $(this).find("td.WIP").text().trim();
                if (txt.length === 0) return;
                var lvWIP = parseFloat(txt.replace(/,/g, '')) || 0;
                WIPTOTAL += lvWIP;
            });
            document.getElementById("wipTOTAL").innerText = Number.isInteger(WIPTOTAL) ? WIPTOTAL : Math.round(WIPTOTAL);
        }

        function onTotalWIPModal() {
            var IQTY = 0,
                OQTY = 0,
                WQTY = 0;

            $("#tblWIPModal tr.mITEM").each(function() {
                var lvIQTY = parseFloat($(this).find("td.IQTY").text());
                var lvOQTY = parseFloat($(this).find("td.OQTY").text());
                var lvWQTY = parseFloat($(this).find("td.WQTY").text());

                if (lvIQTY != 0) IQTY += lvIQTY;
                if (lvOQTY != 0) OQTY += lvOQTY;
                if (lvWQTY != 0) WQTY += lvWQTY;
            });

            var dispIQ = Number.isInteger(IQTY) ? IQTY : Math.round(IQTY);
            var dispOQ = Number.isInteger(OQTY) ? OQTY : Math.round(OQTY);
            var dispWQ = Number.isInteger(WQTY) ? WQTY : Math.round(WQTY);
            document.getElementById("IQTYT").innerText = dispIQ;
            document.getElementById("OQTYT").innerText = dispOQ;
            document.getElementById("WQTYT").innerText = dispWQ;

                // Note: modal totals are shown inside the modal only.
                // We intentionally remove automatic updates to the main grid here
                // so clicking "Get Total" in the modal will not change the main grid.
                // If later needed, this logic can be re-added behind an explicit option.
        }


         function onClear() {
             onDisplayWIP();
             document.getElementById("idMLine").innerText = "" ;
             document.getElementById("idMSono").innerText = "" ;
             document.getElementById("idMBuyer").innerText = "" ;
             document.getElementById("idMStyle").innerText = "" ;
             document.getElementById("idMColor").innerText = "" ;
             document.getElementById("idMP_PRO_TYPE").innerText = "" ;
             document.getElementById("IQTYT").innerText ="";
             document.getElementById("OQTYT").innerText ="";
             document.getElementById("WQTYT").innerText ="";
             document.getElementById('idModalWIP').style.display = 'none';
          }

       function onSaveAdjust(){
    var usrid = document.getElementById("idUSERIDNEW").innerText;
    if (usrid.length === 0){
        alert("Login Again, connection problem.");
        return;
    }

    var valueADJ = [];
    $("#tblWIPBodyModal tr").each(function(i , row) {
        var Cells = row.getElementsByTagName("td");
        var mCHKD = Cells[6].querySelector('input')?.checked || false;
        var mAQTY = Cells[5].firstChild.value || '';

        if (mCHKD === true && mAQTY.length > 0){
            var mSIZE = Cells[1].innerText;
            var selVal = mSIZE + '|' + mAQTY;
            valueADJ.push(selVal);
        }
    });

    if (valueADJ.length > 0){
        // ======= Determine target table by category =======
        var opid = 0;
        var pCatg = $('input[name="PTYPE"]:checked').val();
        if (pCatg == "FINISHING"){
            opid = 10;
        } else if (pCatg == "PACKING"){
            opid = 11;
        } else {
            opid = 5;
        }

        var pLINE = document.getElementById("idMLine").innerText;
        var pSONO = document.getElementById("idMSono").innerText;
        var pBYER = document.getElementById("idMBuyer").innerText;
        var pSTYL = document.getElementById("idMStyle").innerText;
        var pCLOR = document.getElementById("idMColor").innerText;
        var pP_PRO_TYPE = document.getElementById("idMP_PRO_TYPE").innerText;

        // ======= Generate SYSDT =======
        var sysdt = new Date().toISOString().slice(0, 19).replace('T', ' ');

        $.ajax({
            type: 'POST',
            url: 'ajaxLineAdjust.php',
            data: {
                opid: opid,
                usrid: usrid,
                pLINE: pLINE,
                pSONO: pSONO,
                pBYER: pBYER,
                pSTYL: pSTYL,
                pCLOR: pCLOR,
                P_PRO_TYPE: pP_PRO_TYPE,
                pVADJ: valueADJ,
                SYSDT: sysdt   // <-- Send system datetime
            },
            success: function(msg) {
                alert(msg.split('|')[0] || msg);
                try {
                    // If server returned new WIP value after packing save, update main grid cell
                    if (msg.indexOf('|') !== -1) {
                        var parts = msg.split('|');
                        var serverWip = parts[1];
                        if (serverWip !== undefined && serverWip !== null && serverWip !== '') {
                            var curSONO = document.getElementById('idMSono')?.innerText.trim() || '';
                            var found = false;
                            if (curSONO.length > 0) {
                                $("#tblWIPBody tr.item").each(function() {
                                    if (found) return;
                                    var $row = $(this);
                                    var so = $row.find('td').eq(2).text().trim();
                                    if (so === curSONO) {
                                        $row.find('td.WIP').text(serverWip);
                                        found = true;
                                        return;
                                    }
                                });
                            }
                            if (!found) $("#tblWIPBody tr.item").first().find('td.WIP').text(serverWip);
                            onTotalWIP();
                        }
                    }
                } catch(e) { console.error('Error applying server WIP to main grid', e); }

                // Refresh main list to get consistent state from server
                setTimeout(function(){ onDisplayWIP(); }, 300);
                onClear(); // Close modal
            },
            error: function(xhr, status, error){
                alert("Error saving adjustment: " + error);
            }
        });
    } else {
        alert("No adjustment selected or value is empty.");
    }
}

    </script> 

     <style>
/* Make modal start from 20px from top */
/* Modal width 80% and centered */
#idModalWIP .w3-modal-content {
    margin-top: 60px !important;
    width: 70% !important;           /* NEW */
    margin-left: auto !important;    /* Center horizontally */
    margin-right: auto !important;   /* Center horizontally */
}

/* Flexbox header for perfect alignment */
.modal-header-custom {
    display: flex;
    background: #f44336; /* w3-red */
    color: white;
    height: 50px;
    align-items: center;
    border-bottom: 2px solid #ccc;
}

/* Normal cells */
.modal-header-custom .cell {
    flex: 1;
    background: #607d8b; /* w3-blue-grey */
    text-align: center;
    border-right: 1px solid white;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* Close button cell */
.modal-header-custom .close-cell {
    width: 60px;
    background: #f44336;
    text-align: center;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-weight: bold;
    border-left: 1px solid white;
}
.modal-header-custom .close-cell:hover {
    background: #b71c1c;
}


</style>

 </head>


<body class="w3-small" style="background-color: rgb(241, 241, 241);">
    
    <!-- header -->
     <div class="w3-row w3-blue-grey w3-top">
        <div class="w3-col s3 w3-blue-grey w3-center w3-border-right">
            <p>ADJUST</p>
         </div>
        <div class="w3-col s9 w3-blue-grey w3-center">
            <p>ADJUST DATA ON SEWING ,FINISHING , & PACKING </p>
         </div>
      </div>
      <br><br>
    <!-- header -->

    <!--main body -->
        <div class="w3-row" style="overflow-y:scroll;"> 
            <div class="w3-container">
                <select id="optFloor" class="w3-select w3-border" style="width:25%;" onchange="onGetLine()">
                    <option>-- Select Floor --</option>
                </select>
                <br>
                <select id="optLine" class="w3-select w3-border" style="width:25%;">
                    <option>-- Select Line --</option>
                </select>
                <button class="w3-button w3-teal" onclick="onDisplayWIP()">Display WIP</button>
                <input class="w3-radio" id="rbsew" type="radio" name="PTYPE" value="SEWING" checked>
                <label>Sewing</label>
                <input class="w3-radio" id="rbfin" type="radio" name="PTYPE" value="FINISHING">
                <label>Finishing</label>
                <input class="w3-radio" id="rbpak" type="radio" name="PTYPE" value="PACKING">
                <label>PACKING</label>
             </div>
           </div>
         <br>    
        <!-- dataGrid -->
             <div class="w3-container" style="overflow-y:scroll;"> 
                <table class="w3-table-all  w3-striped w3-hoverable" id="tblWIP">
                    <thead>
                        <tr class="w3-light-grey">
                            <th>Slno</th>
                            <th>LineNo</th>
                            <th>SO</th>
                            <th>Buyer</th>
                            <th>Style</th>
                            <th>Color</th>
                            <th>Product Type</th>
                            <th>NOP</th>
                            <th>WIP.Qty</th>
                        </tr>
                    </thead>
                    <tbody id="tblWIPBody">
                    </tbody>
                    <tfoot>
                    <tr class="w3-light-grey">
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td style="font-weight: bold;"><button class="w3-button w3-teal" onclick="onTotalWIP()">Get Total</button></td>
                            <td id="wipTOTAL"style="font-weight: bold;">00000</td>
                        </tr>
                    </tfoot>
                </table>
             </div>
        <!--End-dataGrid -->
        <br><br><br>
    <!--End-main body -->

    <!--footer -->
     <div class="w3-row w3-container w3-bottom w3-blue-grey">
        <a href="initialPage.php">
            <div class="w3-col s3 w3-blue-grey w3-center w3-border-right w3-hover-dark-grey " style="cursor: pointer ;">
                <p>
                    < BACK </p>
            </div>
        </a>
        <div class="w3-col s6 w3-blue-grey w3-center w3-border-right">
            <p>USERID:<span id="idUSERIDNEW"><?php echo $USERIDNEW ; ?></span></p>
        </div>
        <div class="w3-col s3 w3-blue-grey w3-center ">
            <p id="BUDAT"> <?php echo $date ; ?> </p>
        </div>
     </div>
    <!--End-footer -->

    <!--double click modal For DHU -->
      <div id="idModalWIP" class="w3-modal">
     <div class="w3-modal-content w3-animate-top">

              <header class="modal-header-custom">

    <div class="cell"><p id="idMCat">-</p></div>
    <div class="cell"><p id="idMLine">-</p></div>
    <div class="cell"><p id="idMSono">-</p></div>
    <div class="cell"><p id="idMBuyer">-</p></div>
    <div class="cell"><p id="idMStyle">-</p></div>
    <div class="cell"><p id="idMColor">-</p></div>
    <div class="cell"><p id="idMP_PRO_TYPE">-</p></div>

    <!-- Single Close Button -->
    <div class="close-cell" onclick="onClear()">X</div>

</header>

                <div class="w3-row" style="overflow-y:scroll;">
                     <table class="w3-table-all  w3-striped w3-hoverable" id="tblWIPModal">
                            <thead>
                                <tr class="w3-light-grey">
                                    <th>NO</th>
                                    <th>SIZE</th>
                                    <th>INPUT</th>
                                    <th>OUTPUT</th>
                                    <th>WIP</th>
                                    <th>ADJUST</th>
                                    <th>SELECT</th>
                                </tr>
                            </thead>
                            <tbody id="tblWIPBodyModal">
                            </tbody>
                            <tfoot>
                            <tr class="w3-light-grey" style="font-weight: bold;">
                                    <td></td>
                                    <td><button class="w3-button w3-teal" onclick="onTotalWIPModal()">Get Total</button></td>
                                    <td id="IQTYT">0000</td>
                                    <td id="OQTYT">0000</td>
                                    <td id="WQTYT">0000</td>
                                    <td>-</td>
                                    <td><button class="w3-button w3-teal" onclick="onSaveAdjust()">SAVE</button></td>
                                </tr>
                            </tfoot>
                     </table>
                 </div>
              </div>
         </div>
    <!--END - double click modal For DHU -->

 </body>


</html>