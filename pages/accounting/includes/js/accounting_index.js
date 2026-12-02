//====== USER LOG IN VARIABLES ========
var dealercode;
var userid;
var logname;
var ulevel;
var regdate;
var signin;
var xcustno;
var xcustnoupload;
var xvin;
var xcsno;
var xplateno;
let insuranceno;
var xpayid
var xtpremium;
var newdata;
let table;
var rowindex;
let editingRow;
var editinfo = false;
var btnselect;
var viewpending = false;
var viewexpiring = false;
var editpay = false;
var editnetrem = false;
var editcall = false;
var editstatus = false;
var activeCustTab;
var activeVehTab;
///////////////////////// FIRST LOAD SCRIPT ////////////////////////////////////

$(document).ready(function(){


//============== TRANSACTION LIST TABLE FUNCTIONS ============//
function LoadTransactionData() {

    if ($.fn.dataTable.isDataTable('#table_trans')) {
        $('#table_trans').DataTable().clear().destroy();               
    }

    table = $('#table_trans').DataTable({
        language: {
        processing: "Loading Transaction List..."
        },
        processing: true,
        serverSide: false,
        pageLength: 10,
        responsive: true,
        autoWidth: false,
        ajax: {
        url: "../accounting_data.php",
        type: "POST",
        },
        columns: [
            { data: "urutan" },
            { data: "Insurance_No" },
            { data: "Trans_Date" },
            { data: "Trans_Status" },
            { data: "Customer_No" },
            { data: "Full_Name" },
            { data: "Contact_No" },
            { data: "VIN" },
            { data: "CS_No" },
            { data: "Model" },
            { data: "Variant" },
            { data: "Insurance_Company" },
            { data: "ISE_Name" },
            { data: "MP_Name" },
            { data: "button" }
        ],
        columnDefs: [
        {
            targets: [5, 11, 12, 13],
            render: function(data, type, row, meta) {
            const maxLength = 30;
            if (typeof data === 'string' && data.length > maxLength) {
                const truncated = data.substring(0, maxLength) + '...';
                return `<span class="popup-data" title="${data}" data-full="${data}">${truncated}</span>`;
            }
            return data;
            }
        }
        ]
    });
    
    viewpending = false;
    viewexpiring = false;
}

//============== COPY CELL delegation and function ============//
// Event delegation: works after paging, sorting, searching, and AJAX redraws
$('#table_trans tbody').on('click', 'td.copy-cell', function () {
    var value = table.cell(this).data();   // raw data, not the HTML
    copyToClipboard(value, this);
});

function copyToClipboard(text, cellElement) {
    text = String(text).trim();

    function done() {
        var $cell = $(cellElement);

        // avoid stacking multiple badges on rapid clicks
        if ($cell.find('.copied-text').length) return;

        // visual feedback
        $cell.addClass('copied');

        var $msg = $('<span class="copied-text">Copied!</span>');
        $cell.append($msg);

        setTimeout(function () {
            $msg.fadeOut(200, function () { $(this).remove(); });
            $cell.removeClass('copied');
        }, 1000);
    }

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(done);
    } else {
        // Fallback for plain http:// (common on internal systems)
        var $temp = $('<textarea>').val(text).appendTo('body').select();
        document.execCommand('copy');
        $temp.remove();
        done();
    }
}

LoadTransactionData();
//======================================//



//============== Transaction List ============//
function LoadCashBankData() {
    if ($.fn.dataTable.isDataTable('#table_trans')) {
        $('#table_trans').DataTable().clear().destroy();               
    }

    table = $('#cash_and_bank_balances').DataTable({
        language: {
        processing: "Loading Transaction List..."
        },
        processing: true,
        serverSide: false,
        pageLength: 10,
        responsive: true,
        autoWidth: false,
        ajax: {
        url: "../accounting_data.php",
        type: "POST",
        },
        columns: [
            { data: "urutan" },
            { data: "Insurance_No" },
            { data: "Trans_Date" },
            { data: "Trans_Status" },
            { data: "Customer_No" },
            { data: "Full_Name" },
            { data: "Contact_No" },
            { data: "VIN" },
            { data: "CS_No" },
            { data: "Model" },
            { data: "Variant" },
            { data: "Insurance_Company" },
            { data: "ISE_Name" },
            { data: "MP_Name" },
            { data: "button" }
        ],
        columnDefs: [
        {
            targets: [5, 11, 12, 13],
            render: function(data, type, row, meta) {
            const maxLength = 30;
            if (typeof data === 'string' && data.length > maxLength) {
                const truncated = data.substring(0, maxLength) + '...';
                return `<span class="popup-data" title="${data}" data-full="${data}">${truncated}</span>`;
            }
            return data;
            }
        }
        ]
    });
    
    viewpending = false;
    viewexpiring = false;
}


});

