<!-- FILE: /app/views/sales/pos.php -->
<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="pos-screen">
    <h2>Point of Sale</h2>

    <div class="pos-grid">
        <!-- Left side: Product search and cart -->
        <div class="pos-main">
            <div class="pos-header">
                <div class="form-group">
                    <label for="branch-select">Branch:</label>
                    <select id="branch-select" class="form-control">
                        <?php foreach ($branches as $branch): ?>
                        <option value="<?php echo $branch['id']; ?>" <?php echo $branch['id'] == $selected_branch_id ? 'selected' : ''; ?>>
                            <?php echo View::escape($branch['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="product-search">Search Product (Name/SKU/Barcode):</label>
                    <input type="text" id="product-search" class="form-control" placeholder="Type to search..." autofocus>
                </div>
            </div>

            <div id="search-results" class="search-results"></div>

            <div class="cart-section">
                <h3>Cart</h3>
                <table class="table cart-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Qty</th>
                            <th>Subtotal</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="cart-items">
                        <tr class="empty-cart">
                            <td colspan="5">Cart is empty. Search and add products.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right side: Cart summary and checkout -->
        <div class="pos-sidebar">
            <div class="cart-summary">
                <h3>Order Summary</h3>

                <div class="summary-row">
                    <span>Subtotal:</span>
                    <span id="cart-subtotal">$0.00</span>
                </div>

                <div class="summary-row">
                    <span>Tax:</span>
                    <span id="cart-tax">$0.00</span>
                </div>

                <div class="summary-row total">
                    <span>Total:</span>
                    <span id="cart-total">$0.00</span>
                </div>

                <div class="form-group">
                    <label for="customer-phone">Customer Phone (Optional):</label>
                    <input type="text" id="customer-phone" class="form-control" placeholder="Enter phone number">
                </div>

                <div class="form-group">
                    <label for="payment-method">Payment Method:</label>
                    <select id="payment-method" class="form-control">
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="amount-paid">Amount Paid:</label>
                    <input type="number" id="amount-paid" class="form-control" step="0.01" value="0">
                </div>

                <div class="summary-row change">
                    <span>Change:</span>
                    <span id="change-amount">$0.00</span>
                </div>

                <button id="btn-checkout" class="btn btn-success btn-block" disabled>Complete Sale</button>
                <button id="btn-clear" class="btn btn-secondary btn-block">Clear Cart</button>
            </div>
        </div>
    </div>
</div>

<script>
// POS JavaScript
const APP_URL = '<?php echo APP_URL; ?>';
const CSRF_TOKEN = '<?php echo $csrf_token; ?>';

let cart = [];
let searchTimeout;

// Product search
document.getElementById('product-search').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const query = this.value.trim();

    if (query.length < 2) {
        document.getElementById('search-results').innerHTML = '';
        return;
    }

    const branchId = document.getElementById('branch-select').value;

    searchTimeout = setTimeout(() => {
        fetch(`${APP_URL}/sales/searchProducts?q=${encodeURIComponent(query)}&branch_id=${branchId}`)
            .then(res => res.json())
            .then(products => {
                displaySearchResults(products);
            });
    }, 300);
});

function displaySearchResults(products) {
    const container = document.getElementById('search-results');

    if (products.length === 0) {
        container.innerHTML = '<div class="no-results">No products found</div>';
        return;
    }

    let html = '<div class="product-grid">';
    products.forEach(product => {
        html += `
            <div class="product-card" onclick="addToCart(${product.id}, '${escapeHtml(product.name)}', ${product.selling_price}, ${product.tax_rate || 0})">
                <div class="product-name">${escapeHtml(product.name)}</div>
                <div class="product-sku">${escapeHtml(product.sku)}</div>
                <div class="product-price">$${parseFloat(product.selling_price).toFixed(2)}</div>
                <div class="product-stock">Stock: ${product.stock}</div>
            </div>
        `;
    });
    html += '</div>';

    container.innerHTML = html;
}

function addToCart(productId, productName, price, taxRate) {
    const existing = cart.find(item => item.productId === productId);

    if (existing) {
        existing.quantity++;
    } else {
        cart.push({
            productId: productId,
            productName: productName,
            price: parseFloat(price),
            taxRate: parseFloat(taxRate || 0),
            quantity: 1
        });
    }

    updateCartDisplay();
    document.getElementById('product-search').value = '';
    document.getElementById('search-results').innerHTML = '';
}

function updateCartDisplay() {
    const tbody = document.getElementById('cart-items');

    if (cart.length === 0) {
        tbody.innerHTML = '<tr class="empty-cart"><td colspan="5">Cart is empty</td></tr>';
        document.getElementById('btn-checkout').disabled = true;
        updateTotals();
        return;
    }

    let html = '';
    cart.forEach((item, index) => {
        const subtotal = item.price * item.quantity;
        html += `
            <tr>
                <td>${escapeHtml(item.productName)}</td>
                <td>$${item.price.toFixed(2)}</td>
                <td>
                    <input type="number" class="qty-input" min="1" value="${item.quantity}"
                           onchange="updateQuantity(${index}, this.value)">
                </td>
                <td>$${subtotal.toFixed(2)}</td>
                <td><button class="btn btn-danger btn-sm" onclick="removeFromCart(${index})">×</button></td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
    document.getElementById('btn-checkout').disabled = false;
    updateTotals();
}

function updateQuantity(index, quantity) {
    quantity = parseInt(quantity);
    if (quantity < 1) quantity = 1;
    cart[index].quantity = quantity;
    updateCartDisplay();
}

function removeFromCart(index) {
    cart.splice(index, 1);
    updateCartDisplay();
}

function updateTotals() {
    let subtotal = 0;
    let tax = 0;

    cart.forEach(item => {
        const itemSubtotal = item.price * item.quantity;
        subtotal += itemSubtotal;
        tax += itemSubtotal * (item.taxRate / 100);
    });

    const total = subtotal + tax;

    document.getElementById('cart-subtotal').textContent = '$' + subtotal.toFixed(2);
    document.getElementById('cart-tax').textContent = '$' + tax.toFixed(2);
    document.getElementById('cart-total').textContent = '$' + total.toFixed(2);

    // Update amount paid to match total
    document.getElementById('amount-paid').value = total.toFixed(2);
    calculateChange();
}

document.getElementById('amount-paid').addEventListener('input', calculateChange);

function calculateChange() {
    const total = parseFloat(document.getElementById('cart-total').textContent.replace('$', ''));
    const paid = parseFloat(document.getElementById('amount-paid').value) || 0;
    const change = paid - total;

    document.getElementById('change-amount').textContent = '$' + Math.max(0, change).toFixed(2);
}

document.getElementById('btn-clear').addEventListener('click', function() {
    if (cart.length > 0 && confirm('Clear cart?')) {
        cart = [];
        updateCartDisplay();
    }
});

document.getElementById('btn-checkout').addEventListener('click', function() {
    if (cart.length === 0) return;

    const branchId = document.getElementById('branch-select').value;
    const paymentMethod = document.getElementById('payment-method').value;
    const amountPaid = parseFloat(document.getElementById('amount-paid').value);

    const items = cart.map(item => ({
        product_id: item.productId,
        quantity: item.quantity
    }));

    const formData = new FormData();
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('branch_id', branchId);
    formData.append('payment_method', paymentMethod);
    formData.append('amount_paid', amountPaid);
    formData.append('items', JSON.stringify(items));

    fetch(`${APP_URL}/sales/process`, {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert(`Sale completed!\nInvoice: ${data.invoice_number}\nTotal: $${data.total.toFixed(2)}\nChange: $${data.change.toFixed(2)}`);
            cart = [];
            updateCartDisplay();
            document.getElementById('customer-phone').value = '';
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(err => {
        alert('Error processing sale');
        console.error(err);
    });
});

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
