// ===============================
// Bundle Options & Items Manager
// ===============================

let bundleOptions = {};
let currentAddLevel = null;
let allBundleItems = []; // Stores all bundle items from DB
let editItemId = null;
let deleteItemId = null;

const selects = [
    document.getElementById('level1'),
    document.getElementById('level2'),
    document.getElementById('level3'),
    document.getElementById('level4'),
    document.getElementById('level5')
];

// Optional globals from your app (keep backward compatibility)
window.canEditBundleItem = typeof canEditBundleItem !== 'undefined' ? canEditBundleItem : true;

// ===============================
// Helpers for selection & editing
// ===============================

// Traverse the tree to the currently selected node (last chosen level)
function getSelectedNode() {
    let node = bundleOptions;
    for (let i = 0; i < selects.length; i++) {
        const v = selects[i].value;
        if (!v) break;
        if (!node[v]) return null;
        node = node[v];
    }
    return node || null;
}

// Editability for existing records (still blocked for acc_no=0)
function canEditExistingHere() {
    const node = getSelectedNode();
    if (!node) return true;
    return node._acc_no !== 0; // cannot edit under a purely global node
}

// UI hinting (adds are ALWAYS allowed now; we only disable edit/delete buttons)
function updateEditabilityUI() {
    const canEdit = canEditExistingHere();

    // Editability banner (optional)
    const banner = document.getElementById('bundleEditNotice');
    if (banner) {
        if (!canEdit) {
            banner.style.display = 'block';
            banner.textContent = 'This selection contains global defaults (acc_no=0). You CAN add new options/items (scoped to your account), but you cannot edit/delete global ones.';
        } else {
            banner.style.display = 'none';
        }
    }

    // Add buttons are ALWAYS enabled now
    const addBtn = document.getElementById('addItemBtn');
    if (addBtn) {
        addBtn.disabled = false;
        addBtn.title = '';
    }
    const newOptionBtn = document.getElementById('openAddOptionBtn');
    if (newOptionBtn) {
        newOptionBtn.disabled = false;
        newOptionBtn.title = '';
    }
}

// Return like "1.2.3"
function getSelectedBundleId() {
    const idParts = [];
    selects.forEach(select => {
        if (select.value) idParts.push(select.value);
    });
    return idParts.join('.');
}

// ===============================
// Load & Build Options Hierarchy
// ===============================

async function loadBundleOptions() {
    try {
        const res = await fetch('../modules/delivery/getBundleOptions.php');
        const response = await res.json();
        if (response.success && Array.isArray(response.data)) {
            // response.data: [{ id, desc, acc_no }, ...]
            bundleOptions = buildHierarchy(response.data);
            populateSelectBundle(selects[0], bundleOptions);
            updateEditabilityUI();
        } else {
            console.error('Error:', response.message);
        }
    } catch (error) {
        console.error('Fetch error:', error);
    }
}

// Keep _desc and _acc_no at leaves; store children by numeric keys
function buildHierarchy(data) {
    const tree = {};
    data.forEach(item => {
        const parts = (item.id || '').split('.').filter(Boolean);
        let current = tree;
        for (let i = 0; i < parts.length; i++) {
            const part = parts[i];
            if (!current[part]) {
                current[part] = {
                    _desc: null,
                    _acc_no: null
                };
            }
            if (i === parts.length - 1) {
                current[part]._desc = item.desc ?? null;
                current[part]._acc_no = typeof item.acc_no !== 'undefined' ? item.acc_no : null;
            }
            current = current[part];
        }
    });
    return tree;
}

// Populate a select with the immediate children of `options`
function populateSelectBundle(select, options) {
    select.innerHTML = '<option value="">Select...</option>';

    const entries = [];

    for (let key in options) {
        if (key.startsWith('_')) continue; // skip meta fields
        const node = options[key];
        const label = node._desc ? node._desc : key;
        entries.push({ key, label });
    }

    // Pull out "level5" if exists, then sort others alpha by label
    const special = entries.filter(e => e.key === 'level5');
    const others = entries.filter(e => e.key !== 'level5');
    others.sort((a, b) => a.label.localeCompare(b.label));

    const finalList = [...special, ...others];

    finalList.forEach(e => {
        const opt = document.createElement('option');
        opt.value = e.key;
        opt.textContent = e.label;
        select.appendChild(opt);
    });
}

// ===============================
// Selection change handling
// ===============================

function handleChange(level) {
    let currentData = bundleOptions;

    for (let i = 0; i <= level; i++) {
        const value = selects[i].value;
        if (value && currentData[value]) {
            currentData = currentData[value];
        } else {
            currentData = null;
            break;
        }
    }

    for (let i = level + 1; i < selects.length; i++) {
        selects[i].innerHTML = '<option value="">Select...</option>';
    }

    if (currentData && selects[level + 1]) {
        populateSelectBundle(selects[level + 1], currentData);
    }

    updateEditabilityUI();
    renderBundleItems(getSelectedBundleId());
}

// ===============================
// Modals: Add Option
// ===============================

function openAddModal(level) {
    currentAddLevel = level;
    document.getElementById('newOptionInput').value = '';
    document.getElementById('addModal').style.display = 'block';
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = 'none';
}

async function saveNewOption() {
    // ✅ Adds are ALWAYS allowed now — even under global/default nodes.
    // Backend must save with the user's acc_no from session.

    const newDesc = document.getElementById('newOptionInput').value.trim();
    if (!newDesc) {
        alert('Please enter a valid name');
        return;
    }

    closeModal('addModal');

    // Build parent path based on selected chain up to the level where we add
    let idParts = [];
    for (let i = 0; i < currentAddLevel; i++) {
        if (!selects[i].value) {
            alert('Please select the parent option first.');
            return;
        }
        idParts.push(selects[i].value);
    }

    // Traverse to parent node
    let currentNode = bundleOptions;
    for (let i = 0; i < idParts.length; i++) {
        currentNode = currentNode[idParts[i]];
    }

    // Find next numeric child suffix
    let childKeys = Object.keys(currentNode).filter(k => !k.startsWith('_'));
    let newSuffix;
    if (childKeys.length === 0) {
        newSuffix = "1";
    } else {
        childKeys.sort((a, b) => {
            const aNum = parseInt(a.split('.').pop(), 10);
            const bNum = parseInt(b.split('.').pop(), 10);
            return aNum - bNum;
        });
        newSuffix = (parseInt(childKeys[childKeys.length - 1].split('.').pop(), 10) + 1).toString();
    }

    const newId = idParts.length > 0 ? idParts.join('.') + "." + newSuffix : newSuffix;

    try {
        const res = await fetch('../modules/delivery/addBundleOption.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: newId, desc: newDesc })
        });
        const result = await res.json();

        if (result.success) {
            // New user-scoped node; mark acc_no from API if provided, else treat as editable
            currentNode[newSuffix] = { _desc: newDesc, _acc_no: result.data?.acc_no ?? null };

            const option = document.createElement('option');
            option.value = newSuffix;
            option.textContent = newDesc;
            selects[currentAddLevel].appendChild(option);
            selects[currentAddLevel].value = newSuffix;
            handleChange(currentAddLevel);
        } else {
            alert(result.message);
        }
    } catch (error) {
        console.error('Add error:', error);
    }
}

// ===============================
// Items: Load / Render / CRUD
// ===============================

async function loadBundleItems() {
    try {
        const res = await fetch('../modules/delivery/getBundleItems.php');
        const response = await res.json();
        if (response.success && Array.isArray(response.data)) {
            allBundleItems = response.data; // expect each item to have acc_no
        } else {
            console.error('Error loading bundle items:', response.message);
        }
    } catch (error) {
        console.error('Fetch error:', error);
    }
}

function renderBundleItems(bundleId) {
    const tbody = document.querySelector('#list-of-bundle-items tbody');
    tbody.innerHTML = '';

    if (!bundleId) {
        tbody.innerHTML = `<tr><td colspan="8" style="text-align:center;">Select a bundle to view items</td></tr>`;
        return;
    }

    const filteredItems = allBundleItems.filter(item => item.bundle_id === bundleId);

    if (filteredItems.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8" style="text-align:center;">No items found</td></tr>`;
        return;
    }

    const selectionCanEditExisting = canEditExistingHere();

    filteredItems.forEach(item => {
        const row = document.createElement('tr');

        // Existing item is editable only if its acc_no !== 0 AND selection allows editing existing
        const itemEditable = (item.acc_no !== 0) && selectionCanEditExisting;

        let actionButtons = '';
        if (window.canEditBundleItem) {
            if (itemEditable) {
                actionButtons = `
                    <td>
                        <i class="bx bx-edit" onclick="openEditModal(${item.id})"></i>
                        <i class="bx bx-trash" onclick="openDeleteModal(${item.id})"></i>
                    </td>
                `;
            } else {
                actionButtons = `<td></td>`;
            }
        }

        row.innerHTML = `
            <td>${item.qty}</td>
            <td>${item.hcpc || ''}</td>
            <td>${item.description || ''}</td>
            <td>${item.item_option || ''}</td>
            <td>${item.billed || '0.00'}</td>
            <td>${item.tax || '0.00'}</td>
            <td>${item.amount || '0.00'}</td>
            ${actionButtons}
        `;

        tbody.appendChild(row);
    });
}

// Add new item (ALLOWED under any selection; backend must scope to session acc_no)
async function addBundleItem() {
    const qty = document.getElementById('bundle-qty').value.trim();
    const hcpc = document.getElementById('bundle-code').value.trim();
    const desc = document.getElementById('bundle-desc').value.trim();
    const option = document.getElementById('bundle-option').value;
    const bundleId = getSelectedBundleId();
    if (!bundleId) {
        alert('Please select a bundle ID first.');
        return;
    }

    try {
        const res = await fetch('../modules/delivery/addBundleItem.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                bundle_id: bundleId,
                qty: qty || 0,
                hcpc,
                description: desc,
                item_option: option
            })
        });
        const result = await res.json();

        if (result.success) {
            alert('Item added successfully');

            const newItem = result.data ? result.data : {
                id: Date.now(), // temp
                bundle_id: bundleId,
                qty: qty || 0,
                hcpc,
                description: desc,
                item_option: option,
                billed: '0.00',
                tax: '0.00',
                amount: '0.00',
                acc_no: undefined // treated as editable
            };
            newItem.bundle_id = newItem.bundle_id || bundleId;

            allBundleItems.push(newItem);
            renderBundleItems(bundleId);

            document.getElementById('bundle-qty').value = '';
            document.getElementById('bundle-code').value = '';
            document.getElementById('bundle-desc').value = '';
            document.getElementById('bundle-option').value = '';
        } else {
            alert(result.message);
        }
    } catch (error) {
        console.error('Error adding item:', error);
    }
}

// Add item to bundle from external picker (ALLOWED anywhere)
function addItemToBundle(code, description, price) {
    const bundleId = getSelectedBundleId();
    if (!bundleId) {
        alert("Please select a bundle first.");
        return;
    }

    const payload = {
        bundle_id: bundleId,
        qty: 1,
        hcpc: code,
        description: description,
        item_option: 'PURCHASE',
        billed: price
    };

    fetch('../modules/delivery/addBundleItem.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
        .then(res => res.json())
        .then(response => {
            if (response.success) {
                const created = response.data ? response.data : {
                    id: Date.now(),
                    bundle_id: bundleId,
                    qty: 1,
                    hcpc: code,
                    description: description,
                    item_option: 'PURCHASE',
                    billed: price || '0.00',
                    tax: '0.00',
                    amount: price || '0.00',
                    acc_no: undefined
                };
                created.bundle_id = created.bundle_id || bundleId;

                allBundleItems.push(created);
                renderBundleItems(bundleId);
                closeModal('delivery-search-proc-bundle');
            } else {
                alert(response.message || 'Failed to add item.');
            }
        })
        .catch(error => {
            console.error('Error adding item to bundle:', error);
            alert('An error occurred. Please try again.');
        });
}

// Edit Modal
function openEditModal(id) {
    const item = allBundleItems.find(i => i.id == id);
    if (!item) return;

    // cannot edit global items OR when selection node itself is global
    if (item.acc_no === 0 || !canEditExistingHere()) {
        alert('Editing is disabled for global/default items or selections.');
        return;
    }

    editItemId = id;
    document.getElementById('editItemId').value = id;
    document.getElementById('editQty').value = item.qty;
    document.getElementById('editCode').value = item.hcpc;
    document.getElementById('editDesc').value = item.description;
    document.getElementById('editOption').value = item.item_option;
    document.getElementById('editBilled').value = item.billed;

    document.getElementById('editItemModal').style.display = 'flex';
}

function closeEditModal() {
    document.getElementById('editItemModal').style.display = 'none';
}

async function updateItem() {
    const item = allBundleItems.find(i => i.id == editItemId);
    if (!item || item.acc_no === 0 || !canEditExistingHere()) {
        alert('Editing is disabled for global/default items or selections.');
        return;
    }

    const qty = document.getElementById('editQty').value.trim();
    const hcpc = document.getElementById('editCode').value.trim();
    const desc = document.getElementById('editDesc').value.trim();
    const option = document.getElementById('editOption').value;
    const billed = document.getElementById('editBilled').value.trim();

    try {
        const res = await fetch('../modules/delivery/updateBundleItem.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                id: editItemId,
                qty,
                hcpc,
                description: desc,
                item_option: option,
                billed
            })
        });
        const result = await res.json();

        if (result.success) {
            const index = allBundleItems.findIndex(i => i.id == editItemId);
            if (index !== -1) {
                allBundleItems[index] = {
                    ...allBundleItems[index],
                    qty,
                    hcpc,
                    description: desc,
                    item_option: option,
                    billed
                };
            }
            renderBundleItems(getSelectedBundleId());
            closeEditModal();
            alert('Item updated successfully');
        } else {
            alert(result.message);
        }
    } catch (error) {
        console.error('Update error:', error);
    }
}

// Delete
function openDeleteModal(id) {
    const item = allBundleItems.find(i => i.id == id);
    if ((item && item.acc_no === 0) || !canEditExistingHere()) {
        alert('Deleting is disabled for global/default items or selections.');
        return;
    }
    deleteItemId = id;
    document.getElementById('deleteItemModal').style.display = 'flex';
}

function closeDeleteModal() {
    document.getElementById('deleteItemModal').style.display = 'none';
}

async function confirmDeleteItem() {
    const item = allBundleItems.find(i => i.id == deleteItemId);
    if ((item && item.acc_no === 0) || !canEditExistingHere()) {
        alert('Deleting is disabled for global/default items or selections.');
        return;
    }

    try {
        const res = await fetch('../modules/delivery/deleteBundleItem.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: deleteItemId })
        });
        const result = await res.json();

        if (result.success) {
            alert('Item deleted successfully');
            allBundleItems = allBundleItems.filter(i => i.id != deleteItemId);
            renderBundleItems(getSelectedBundleId());
            closeDeleteModal();
        } else {
            alert(result.message);
        }
    } catch (error) {
        console.error('Delete error:', error);
    }
}

// ===============================
// Event Listeners & Initial Load
// ===============================

selects.forEach((select, index) => {
    select.addEventListener('change', () => handleChange(index));
});

loadBundleOptions();
loadBundleItems();
