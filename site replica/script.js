/* ==========================================
   URBANBASKET - SHARED JAVASCRIPT
========================================== */


/* ==========================================
   1. PRODUCT DATABASE
========================================== */

const PRODUCTS = [
    {
        id: "sneakers",
        name: "Everyday Sneakers",
        price: 1499,
        category: "Fashion",
        tag: "Bestseller",
        description:
            "Comfortable everyday sneakers with a clean, versatile look.",
        image:
            "https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=900&q=85"
    },

    {
        id: "tote",
        name: "Canvas Everyday Tote",
        price: 699,
        category: "Accessories",
        tag: "Popular",
        description:
            "A roomy canvas tote for daily errands, classes, and weekends.",
        image:
            "https://images.unsplash.com/photo-1590874103328-eac38a683ce7?auto=format&fit=crop&w=900&q=85"
    },

    {
        id: "lamp",
        name: "Minimal Table Lamp",
        price: 1299,
        category: "Home & Living",
        tag: "New",
        description:
            "A warm, minimalist lamp to make your favourite corner feel cosy.",
        image:
            "https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=900&q=85"
    },

    {
        id: "bottle",
        name: "Insulated Water Bottle",
        price: 549,
        category: "Accessories",
        tag: "Everyday pick",
        description:
            "A reusable bottle designed to travel with you throughout the day.",
        image:
            "https://images.unsplash.com/photo-1602143407151-7111542de6e8?auto=format&fit=crop&w=900&q=85"
    },

    {
        id: "hoodie",
        name: "Relaxed Fit Hoodie",
        price: 1199,
        category: "Fashion",
        tag: "Comfort pick",
        description:
            "A relaxed layer for cool mornings, evenings, and easy weekends.",
        image:
            "https://images.unsplash.com/photo-1556821840-3a63f95609a7?auto=format&fit=crop&w=900&q=85"
    },

    {
        id: "organizer",
        name: "Desk Organizer",
        price: 399,
        category: "Home & Living",
        tag: "Under ₹500",
        description:
            "Keep everyday stationery and small essentials neatly in place.",
        image:
            "https://images.unsplash.com/photo-1499951360447-b19be8fe80f5?auto=format&fit=crop&w=900&q=85"
    }
];


/* ==========================================
   2. CART STORAGE FUNCTIONS
========================================== */

// Read the cart from localStorage.
function readCart() {
    try {
        const cart = JSON.parse(localStorage.getItem("cart"));

        return Array.isArray(cart) ? cart : [];

    } catch (error) {
        return [];
    }
}


// Save the cart to localStorage.
function saveCart(cart) {
    localStorage.setItem("cart", JSON.stringify(cart));

    updateCartCount();
}


// Format prices in Indian Rupees.
function money(amount) {
    return "₹" + Number(amount || 0).toLocaleString("en-IN");
}


// Update the cart quantity shown in the navigation.
function updateCartCount() {
    const cartCount = document.getElementById("cart-count");

    if (!cartCount) {
        return;
    }

    const totalItems = readCart().reduce((total, item) => {
        return total + Math.max(0, Number(item.quantity) || 0);
    }, 0);

    cartCount.textContent = totalItems;
}


/* ==========================================
   3. ADD PRODUCTS TO CART
========================================== */

function addToCart(productId, quantity = 1) {

    const product = PRODUCTS.find(item => item.id === productId);

    if (!product) {
        return;
    }

    const cart = readCart();

    const amount = Math.max(
        1,
        Math.min(99, parseInt(quantity, 10) || 1)
    );

    const existingItem = cart.find(item => item.id === productId);

    if (existingItem) {

        existingItem.quantity = Math.min(
            99,
            (Number(existingItem.quantity) || 1) + amount
        );

    } else {

        cart.push({
            ...product,
            quantity: amount
        });

    }

    saveCart(cart);

    // Give the user a short confirmation.
    const button = document.activeElement;

    if (button && button.matches("button")) {

        const originalText = button.textContent;

        button.textContent = "✓ Added";

        setTimeout(() => {
            button.textContent = originalText;
        }, 900);

    }
}


/* ==========================================
   4. CREATE PRODUCT CARDS
========================================== */

function productCard(product) {

    return `
        <article class="product-card">

            <a
                class="product-image-wrap"
                href="product.html?id=${encodeURIComponent(product.id)}">

                <img
                    src="${product.image}"
                    alt="${product.name}"
                    loading="lazy">

                <span class="product-tag">
                    ${product.tag}
                </span>

            </a>

            <div class="product-info">

                <p class="product-category">
                    ${product.category}
                </p>

                <h3>
                    <a href="product.html?id=${encodeURIComponent(product.id)}">
                        ${product.name}
                    </a>
                </h3>

                <p class="description">
                    ${product.description}
                </p>

                <div class="product-card-bottom">

                    <span class="product-price">
                        ${money(product.price)}
                    </span>

                    <button
                        class="add-button"
                        type="button"
                        data-add="${product.id}">

                        + Add to cart

                    </button>

                </div>

            </div>

        </article>
    `;
}


// Render product cards into a particular HTML element.
function renderCards(elementId, products) {

    const element = document.getElementById(elementId);

    if (!element) {
        return;
    }

    element.innerHTML = products.map(productCard).join("");
}


// Update an element's text.
function setText(elementId, value) {

    const element = document.getElementById(elementId);

    if (element) {
        element.textContent = value;
    }

}


/* ==========================================
   5. SHOPPING CART PAGE
========================================== */

function renderCart() {

    const container = document.getElementById("cart-products");

    // Stop if the current page is not the cart page.
    if (!container) {
        return;
    }

    const cart = readCart();

    const emptyCart = document.getElementById("empty-cart");

    container.innerHTML = "";


    // Handle an empty cart.
    if (cart.length === 0) {

        emptyCart.hidden = false;

        setText("cart-subtotal", money(0));
        setText("cart-delivery", "Free");
        setText("cart-total", money(0));

        updateCartCount();

        return;
    }


    emptyCart.hidden = true;

    let subtotal = 0;


    // Display every cart item.
    cart.forEach((item, index) => {

        const product =
            PRODUCTS.find(product => product.id === item.id) || item;

        const quantity = Math.max(
            1,
            Math.min(99, parseInt(item.quantity, 10) || 1)
        );

        const price = Number(product.price) || 0;

        const itemTotal = price * quantity;

        subtotal += itemTotal;


        // Create cart item.
        const article = document.createElement("article");

        article.className = "cart-item";


        // Product image.
        const image = document.createElement("img");

        image.src = product.image ||
            "https://placehold.co/240x240?text=Product";

        image.alt = product.name || "Product";

        image.onerror = function () {
            this.onerror = null;
            this.src = "https://placehold.co/240x240?text=Product";
        };


        // Product details.
        const details = document.createElement("div");

        details.className = "cart-item-details";


        // Product name.
        const title = document.createElement("h3");

        title.textContent = product.name || "Product";


        // Product price.
        const priceText = document.createElement("p");

        priceText.className = "item-price";

        priceText.textContent = money(price);


        // Quantity controls.
        const quantityWrapper = document.createElement("div");

        quantityWrapper.className = "quantity-control";


        const label = document.createElement("label");

        label.textContent = "Qty:";

        label.htmlFor = "qty-" + index;


        const input = document.createElement("input");

        input.type = "number";

        input.id = "qty-" + index;

        input.min = "1";

        input.max = "99";

        input.value = quantity;


        // Update quantity when changed.
        input.addEventListener("change", function () {

            const updatedCart = readCart();

            if (!updatedCart[index]) {
                return;
            }

            updatedCart[index].quantity = Math.max(
                1,
                Math.min(99, parseInt(input.value, 10) || 1)
            );

            saveCart(updatedCart);

            renderCart();

        });


        quantityWrapper.append(label, input);


        // Total for this item.
        const lineTotal = document.createElement("p");

        lineTotal.textContent = "Item total: " + money(itemTotal);


        // Remove button.
        const removeButton = document.createElement("button");

        removeButton.type = "button";

        removeButton.className = "remove-btn";

        removeButton.textContent = "🗑 Remove";


        removeButton.addEventListener("click", function () {

            const updatedCart = readCart();

            if (updatedCart[index]) {

                const confirmed = confirm(
                    "Remove " +
                    (updatedCart[index].name || "this product") +
                    " from your cart?"
                );

                if (confirmed) {

                    updatedCart.splice(index, 1);

                    saveCart(updatedCart);

                    renderCart();

                }

            }

        });


        // Assemble the cart item.
        details.append(
            title,
            priceText,
            quantityWrapper,
            lineTotal,
            removeButton
        );

        article.append(image, details);

        container.append(article);

    });


    // Update order summary.
    setText("cart-subtotal", money(subtotal));

    setText("cart-delivery", "Free");

    setText("cart-total", money(subtotal));

    updateCartCount();

}


/* ==========================================
   6. PRODUCT DETAILS PAGE
========================================== */

function renderProductDetail() {

    const target = document.getElementById("product-detail");

    if (!target) {
        return;
    }


    // Read the product ID from the URL.
    const parameters = new URLSearchParams(window.location.search);

    const productId = parameters.get("id") || PRODUCTS[0].id;


    // Find the selected product.
    const product = PRODUCTS.find(item => item.id === productId);


    // Handle invalid product IDs.
    if (!product) {

        target.innerHTML = `
            <div class="empty-state">

                <h2>Product not found</h2>

                <a class="btn" href="products.html">
                    Shop all products
                </a>

            </div>
        `;

        return;
    }


    // Display product details.
    target.innerHTML = `

        <div class="product-detail-layout">

            <img
                class="product-detail-image"
                src="${product.image}"
                alt="${product.name}">

            <div class="product-detail-copy">

                <p class="eyebrow">
                    ${product.category.toUpperCase()}
                </p>

                <h1>${product.name}</h1>

                <p class="detail-price">
                    ${money(product.price)}
                </p>

                <p>${product.description}</p>

                <div class="detail-actions">

                    <label for="detail-quantity">
                        Quantity
                    </label>

                    <input
                        class="detail-quantity"
                        id="detail-quantity"
                        type="number"
                        min="1"
                        max="99"
                        value="1">

                    <button
                        class="btn"
                        id="detail-add"
                        type="button">

                        Add to cart →

                    </button>

                </div>

                <p class="summary-note">
                    Demo product listing.
                </p>

                <a class="text-link" href="products.html">
                    ← Back to shop
                </a>

            </div>

        </div>

    `;


    // Add the selected quantity to the cart.
    document.getElementById("detail-add").addEventListener(
        "click",
        function () {

            const quantity = document.getElementById(
                "detail-quantity"
            ).value;

            addToCart(product.id, quantity);

        }
    );

}


/* ==========================================
   7. DARK MODE
========================================== */

function initDarkMode() {

    const button = document.getElementById("dark-mode-toggle");


    // Restore the saved theme.
    document.body.classList.toggle(
        "dark-mode",
        localStorage.getItem("urbanbasket-dark-mode") === "enabled"
    );


    if (!button) {
        return;
    }


    // Update the button label.
    function updateButtonLabel() {

        if (document.body.classList.contains("dark-mode")) {

            button.textContent = "☀️ Light Mode";

        } else {

            button.textContent = "🌙 Dark Mode";

        }

    }


    updateButtonLabel();


    // Toggle between dark and light themes.
    button.addEventListener("click", function () {

        document.body.classList.toggle("dark-mode");

        const darkModeEnabled =
            document.body.classList.contains("dark-mode");

        localStorage.setItem(
            "urbanbasket-dark-mode",
            darkModeEnabled ? "enabled" : "disabled"
        );

        updateButtonLabel();

    });

}


/* ==========================================
   8. MOBILE NAVIGATION
========================================== */

function initNavigation() {

    const button = document.querySelector(".menu-toggle");

    const links = document.querySelector(".nav-links");


    if (!button || !links) {
        return;
    }


    button.setAttribute("aria-expanded", "false");


    button.addEventListener("click", function () {

        const isOpen = links.classList.toggle("open");

        button.setAttribute("aria-expanded", String(isOpen));

        button.textContent = isOpen ? "✕" : "☰";

    });

}


/* ==========================================
   9. PRODUCT SEARCH
========================================== */

function initSearch() {

    const searchInput = document.getElementById("product-search");

    if (!searchInput) {
        return;
    }


    function searchProducts() {

        const query = searchInput.value.trim().toLowerCase();


        // Search product names, categories, and descriptions.
        const filteredProducts = PRODUCTS.filter(product => {

            const searchableText = [
                product.name,
                product.category,
                product.description
            ].join(" ").toLowerCase();

            return searchableText.includes(query);

        });


        // Display matching products.
        renderCards("all-products", filteredProducts);


        // Update the product count.
        setText(
            "product-count",
            filteredProducts.length +
            " product" +
            (filteredProducts.length === 1 ? "" : "s") +
            " found"
        );


        // Show or hide the no-results message.
        const emptyMessage = document.getElementById("no-products");

        if (emptyMessage) {
            emptyMessage.hidden = filteredProducts.length > 0;
        }

    }


    searchInput.addEventListener("input", searchProducts);

    searchProducts();

}


/* ==========================================
   10. CONTACT FORM
========================================== */

function initContact() {

    const form = document.getElementById("contact-form");

    if (!form) {
        return;
    }


    form.addEventListener("submit", function (event) {

        event.preventDefault();


        setText(
            "form-feedback",
            "Thanks! Your message has been validated. " +
            "This demo does not send emails."
        );


        form.reset();

    });

}


/* ==========================================
   11. ADD-TO-CART BUTTONS
========================================== */

// Event delegation handles product cards,
// including cards rendered dynamically by JavaScript.

document.addEventListener("click", function (event) {

    const button = event.target.closest("[data-add]");

    if (button) {

        addToCart(button.dataset.add, 1);

    }

});


/* ==========================================
   12. CHECKOUT DEMO
========================================== */

function initCheckout() {

    const checkoutButton = document.getElementById("checkout-button");

    if (!checkoutButton) {
        return;
    }


    checkoutButton.addEventListener("click", function () {

        const cart = readCart();


        if (cart.length === 0) {

            alert("Your cart is empty. Add a product first.");

            return;

        }


        alert(
            "This is a front-end demo. " +
            "Checkout and payment are not connected."
        );

    });

}


/* ==========================================
   13. INITIALIZE WEBSITE
========================================== */

document.addEventListener("DOMContentLoaded", function () {

    initDarkMode();

    initNavigation();

    updateCartCount();


    // Show the first three products on the home page.
    renderCards(
        "featured-products",
        PRODUCTS.slice(0, 3)
    );


    // Initialize page-specific functionality.
    initSearch();

    renderProductDetail();

    renderCart();

    initContact();

    initCheckout();

    initNavigationSearch();

    updateCartCount();

    renderCards(feartured-products, PRODUCTS.slice(0, 3));
});

    initSearch();

    renderProductDetail();

    renderCart();

    initContact();

    initCheckout();

});