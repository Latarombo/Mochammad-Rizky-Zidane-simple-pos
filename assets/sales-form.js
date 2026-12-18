const saleForm = document.getElementById('sale-form');
const itemRows = document.getElementById('item-rows');
const itemRowTemplate = document.getElementById('item-row-template');
const grandTotalCell = document.getElementById('grand-total');
const formMessage = document.getElementById('form-message');
const newSaleButton = document.getElementById('new-sale');
const saveSaleButton = document.getElementById('save-sale');

const formatCurrency = (amount) => 'Rp ' + amount.toLocaleString('id-ID');

function recalculateTotals() {
    let grandTotal = 0;

    itemRows.querySelectorAll('tr').forEach((row) => {
        const selectedOption = row.querySelector('select').selectedOptions[0];
        const unitPrice = Number(selectedOption?.dataset.price ?? 0);
        const quantity = Number(
            row.querySelector('input[name="quantity[]"]').value || 0,
        );
        const subtotal = unitPrice * quantity;

        row.querySelector('.item-price').textContent =
            formatCurrency(unitPrice);
        row.querySelector('.item-subtotal').textContent =
            formatCurrency(subtotal);
        grandTotal += subtotal;
    });

    grandTotalCell.textContent = formatCurrency(grandTotal);
}

function addItemRow() {
    itemRows.appendChild(itemRowTemplate.content.cloneNode(true));
    recalculateTotals();
}

function showMessage(message, isError) {
    formMessage.textContent = message;
    formMessage.classList.toggle('error', isError);
    formMessage.hidden = false;
}

document.getElementById('add-item').addEventListener('click', addItemRow);

itemRows.addEventListener('input', recalculateTotals);
itemRows.addEventListener('change', recalculateTotals);
itemRows.addEventListener('click', (event) => {
    if (event.target.classList.contains('remove-item')) {
        event.target.closest('tr').remove();
        recalculateTotals();
    }
});

saleForm.addEventListener('submit', async (event) => {
    event.preventDefault();

    if (saveSaleButton.disabled) {
        return;
    }

    saveSaleButton.disabled = true;

    try {
        const response = await fetch(saleForm.action, {
            method: 'POST',
            body: new FormData(saleForm),
        });
        const result = await response.json();

        if (!response.ok) {
            showMessage(result.message, true);
            saveSaleButton.disabled = false;
            return;
        }

        showMessage(
            'Transaksi ' + result.invoice_number + ' tersimpan.',
            false,
        );
        newSaleButton.hidden = false;
    } catch (error) {
        showMessage('Gagal menyimpan, periksa koneksi.', true);
        saveSaleButton.disabled = false;
    }
});

newSaleButton.addEventListener('click', () => {
    saleForm.elements.customer_code.value = '';
    document.querySelector('.customer-name').textContent = '';
    itemRows.innerHTML = '';
    addItemRow();
    formMessage.hidden = true;
    newSaleButton.hidden = true;
    saveSaleButton.disabled = false;
    saleForm.elements.customer_code.focus();
});

addItemRow();
