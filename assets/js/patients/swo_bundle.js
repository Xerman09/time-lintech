// ===============================
// SWO Bundle Options & Items
// ===============================

let swoBundleOptions = {};
let swoCurrentAddLevel = null;
let swoAllBundleItems = [];   // [{ id, bundle_id, code, desc, option, criteria_1, criteria_2, acc_no }]
let editSwoItemId = null;
let deleteSwoItemId = null;

// Optional global edit gate (back-compat)
window.canEditSWOBundleItem = typeof canEditSWOBundleItem !== 'undefined' ? canEditSWOBundleItem : true;

const swoSelects = [
    document.getElementById('swo-level1'),
    document.getElementById('swo-level2'),
    document.getElementById('swo-level3'),
    document.getElementById('swo-level4'),
    document.getElementById('swo-level5')
];

/* --------------------------------
   Helpers: selection + editability
----------------------------------*/

// Traverse to currently selected node
function getSelectedSwoNode() {
    let node = swoBundleOptions;
    for (let i = 0; i < swoSelects.length; i++) {
        const v = swoSelects[i].value;
        if (!v) break;
        if (!node[v]) return null;
        node = node[v];
    }
    return node || null;
}

// Node is "purely global" if it has acc_no set {0} only.
function swoSelectionIsPurelyGlobal() {
    const node = getSelectedSwoNode();
    if (!node) return false; // nothing selected, don't block
    const set = node._acc_nos || [];
    const uniq = Array.isArray(set) ? Array.from(new Set(set)) : [];
    if (uniq.length === 0) return false;
    return uniq.every(n => Number(n) === 0);
}

// Existing records are editable only when:
//  - the selection is NOT purely global, and
//  - the item itself has acc_no !== 0
function swoCanEditExistingHere() {
    return !swoSelectionIsPurelyGlobal();
}

function updateSwoEditabilityUI() {
    const canEditHere = swoCanEditExistingHere();

    const banner = document.getElementById('swoBundleEditNotice');
    if (banner) {
        if (!canEditHere) {
            banner.style.display = 'block';
            banner.textContent =
                'This selection contains only global defaults (acc_no=0). You CAN add new options/items (scoped to your account), but you cannot edit/delete global ones.';
        } else {
            banner.style.display = 'none';
        }
    }

    // Adds are ALWAYS allowed
    const addBtn = document.getElementById('addSwoItemBtn');
    if (addBtn) {
        addBtn.disabled = false;
        addBtn.title = '';
    }
    const newOptionBtn = document.getElementById('openAddSwoOptionBtn');
    if (newOptionBtn) {
        newOptionBtn.disabled = false;
        newOptionBtn.title = '';
    }
}

// Return like "1.2.3"
function getSelectedSwoBundleId() {
    const idParts = [];
    swoSelects.forEach(sel => {
        if (sel.value) idParts.push(sel.value);
    });
    return idParts.join('.');
}

/* -------------------------------
   Load & Build Options Hierarchy
---------------------------------*/

async function loadSwoBundleOptions() {
    try {
        const res = await fetch('../modules/delivery/getSwoBundleOption.php');
        const response = await res.json();
        if (response.success && Array.isArray(response.data)) {
            // expects: [{ id, description, acc_no }]
            swoBundleOptions = buildSwoHierarchy(response.data);
            populateSelectSwoBundle(swoSelects[0], swoBundleOptions);
            updateSwoEditabilityUI();
        } else {
            console.error('Error:', response.message);
        }
    } catch (err) {
        console.error('Fetch error:', err);
    }
}

// Build tree that stores _desc and a set of _acc_nos at every node
function buildSwoHierarchy(data) {
    // fullId => desc / acc_no aggregator
    const labelById = new Map();
    const accNosById = new Map();

    data.forEach(row => {
        const id = String(row.id || '').trim();
        const d = String((row.description ?? row.desc ?? '')).trim();
        const acc = row.acc_no == null ? null : Number(row.acc_no);

        if (!id) return;
        if (!labelById.has(id) && d) labelById.set(id, d);

        if (!accNosById.has(id)) accNosById.set(id, new Set());
        if (acc !== null && !Number.isNaN(acc)) accNosById.get(id).add(acc);
    });

    const tree = {};
    data.forEach(row => {
        const id = String(row.id || '').trim();
        if (!id) return;
        const parts = id.split('.').filter(Boolean);

        let current = tree;
        let path = '';

        for (let i = 0; i < parts.length; i++) {
            const seg = parts[i];
            if (!current[seg]) current[seg] = {};

            current = current[seg];
            path = path ? `${path}.${seg}` : seg;

            // write label if present and not yet set, or upgrade from null
            const label = labelById.get(path) || null;
            if (current._desc === undefined) {
                current._desc = label;
            } else if (!current._desc && label) {
                current._desc = label;
            }

            // accumulate acc_nos for the node
            const set = accNosById.get(path);
            if (!current._acc_nos) current._acc_nos = [];
            if (set && set.size) {
                // merge unique
                const merged = new Set([...(current._acc_nos || []), ...Array.from(set)]);
                current._acc_nos = Array.from(merged);
            }
        }
    });

    return tree;
}

// Populate select; sort alphabetically with special 'level5' handling
function populateSelectSwoBundle(select, options) {
    select.innerHTML = '<option value="">Select...</option>';

    const entries = [];
    for (let key in options) {
        if (key.startsWith('_')) continue; // skip meta
        const node = options[key];
        const label = node._desc ? node._desc : key;
        entries.push({ key, label });
    }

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

/* -----------------------------
   Selection change handling
-------------------------------*/

function handleSwoChange(level) {
    let currentData = swoBundleOptions;

    for (let i = 0; i <= level; i++) {
        const value = swoSelects[i].value;
        if (value && currentData[value]) {
            currentData = currentData[value];
        } else {
            currentData = null;
            break;
        }
    }

    for (let i = level + 1; i < swoSelects.length; i++) {
        swoSelects[i].innerHTML = '<option value="">Select...</option>';
    }

    if (currentData && swoSelects[level + 1]) {
        populateSelectSwoBundle(swoSelects[level + 1], currentData);
    }

    updateSwoEditabilityUI();
    renderSWOBundleItems(getSelectedSwoBundleId());
}

/* -----------------------------
   Add Option (always allowed)
-------------------------------*/

function openSwoAddModal(level) {
    swoCurrentAddLevel = level;
    document.getElementById('newSwoOptionInput').value = '';
    document.getElementById('addSwoModal').style.display = 'block';
}

async function saveNewSwoOption() {
    const newDesc = document.getElementById('newSwoOptionInput').value.trim();
    if (!newDesc) {
        alert('Please enter a valid name');
        return;
    }

    closeModal('addSwoModal');

    // Build parent id parts from the currently selected levels
    const idParts = [];
    for (let i = 0; i < swoCurrentAddLevel; i++) {
        if (!swoSelects[i].value) {
            alert('Please select the parent option first.');
            return;
        }
        idParts.push(swoSelects[i].value);
    }

    // Traverse swoBundleOptions to reach the correct parent node
    let currentNode = swoBundleOptions;
    for (let i = 0; i < idParts.length; i++) {
        if (!currentNode || !currentNode[idParts[i]]) {
            alert('Invalid parent path. Please reselect the parent.');
            return;
        }
        currentNode = currentNode[idParts[i]];
    }

    // 🔒 Block add if a GLOBAL option with the same label already exists here
    const targetLabel = newDesc.toLowerCase();
    const hasGlobalDuplicate = Object.keys(currentNode)
        .filter(k => !k.startsWith('_')) // only child nodes
        .some(k => {
            const child = currentNode[k];
            const labelMatches = (child?._desc || '').toLowerCase() === targetLabel;
            const accs = Array.isArray(child?._acc_nos) ? child._acc_nos : [];
            const isGlobal = accs.some(n => Number(n) === 0);
            return labelMatches && isGlobal;
        });

    if (hasGlobalDuplicate) {
        alert('Cannot add: a global/default option with the same name already exists here.');
        return;
    }

    // Compute next numeric suffix based on existing child keys (excluding meta fields)
    const childKeys = Object.keys(currentNode || {}).filter(k => !k.startsWith('_'));
    let newSuffix;
    if (childKeys.length === 0) {
        newSuffix = '1';
    } else {
        childKeys.sort((a, b) => {
            const aNum = parseInt(a.split('.').pop(), 10);
            const bNum = parseInt(b.split('.').pop(), 10);
            return aNum - bNum;
        });
        const lastNum = parseInt(childKeys[childKeys.length - 1].split('.').pop(), 10);
        newSuffix = String(lastNum + 1);
    }

    const newId = idParts.length > 0 ? idParts.join('.') + '.' + newSuffix : newSuffix;

    try {
        const res = await fetch('../modules/swo/addSwoBundleOption.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: newId, desc: newDesc })
        });
        const result = await res.json();

        if (result.success) {
            // Locally add; mark as user-scoped by default (backend stamps real acc_no)
            const acc = (result.data && typeof result.data.acc_no !== 'undefined')
                ? result.data.acc_no
                : null;

            currentNode[newSuffix] = {
                _desc: newDesc,
                _acc_nos: acc == null ? [] : [Number(acc)]
            };

            const option = document.createElement('option');
            option.value = newSuffix;
            option.textContent = newDesc;
            swoSelects[swoCurrentAddLevel].appendChild(option);
            swoSelects[swoCurrentAddLevel].value = newSuffix;

            handleSwoChange(swoCurrentAddLevel);
        } else {
            alert(result.message || 'Failed to add option.');
        }
    } catch (error) {
        console.error('Add error:', error);
        alert('An error occurred while adding the option.');
    }
}


/* -----------------------------
   Items: Load / Render / CRUD
-------------------------------*/

async function loadSwoBundleItems() {
    try {
        const res = await fetch('../modules/swo/getSwoBundleItem.php');
        const response = await res.json();
        if (response.success && Array.isArray(response.data)) {
            swoAllBundleItems = response.data; // each item should include acc_no
        } else {
            console.error('Error loading SWO bundle items:', response.message);
        }
    } catch (err) {
        console.error('Fetch error:', err);
    }
}

function renderSWOBundleItems(bundleId) {
    const tbody = document.querySelector('#list-of-swo-bundle-items tbody');
    tbody.innerHTML = '';

    if (!bundleId) {
        tbody.innerHTML = `<tr><td colspan="8" style="text-align:center;">Select a bundle to view items</td></tr>`;
        return;
    }

    const filtered = swoAllBundleItems.filter(it => it.bundle_id === bundleId);

    if (filtered.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8" style="text-align:center;">No items found</td></tr>`;
        return;
    }

    const selectionCanEditExisting = swoCanEditExistingHere();

    filtered.forEach(item => {
        const row = document.createElement('tr');

        // existing item editable only if:
        //  - item.acc_no !== 0 AND selection allows editing existing
        const itemEditable = (Number(item.acc_no) !== 0) && selectionCanEditExisting;

        let actionButtons = '';
        if (window.canEditSWOBundleItem) {
            if (itemEditable) {
                actionButtons = `
          <td>
            <i class="bx bx-edit" onclick="openEditSWOModal(${item.id})"></i>
            <i class="bx bx-trash" onclick="openSwoDeleteModal(${item.id})"></i>
          </td>
        `;
            } else {
                //actionButtons = `<td></td>`;
                actionButtons = `
          <td>
            <i class="bx bx-edit" onclick="openEditSWOModal(${item.id})"></i>
            <i class="bx bx-trash" onclick="openSwoDeleteModal(${item.id})"></i>
          </td>
        `;
            }
        }

        row.innerHTML = `
      <td style="border:1px solid #ccc; padding:2px 8px;">${item.code || ''}</td>
      <td style="border:1px solid #ccc; padding:2px 8px;">${item.desc || ''}</td>
      <td style="border:1px solid #ccc; padding:2px 8px;">${item.option || ''}</td>
      <td style="border:1px solid #ccc; padding:2px 8px;">${item.criteria_1 || ''}</td>
      <td style="border:1px solid #ccc; padding:2px 8px;">${item.criteria_2 || ''}</td>
      ${actionButtons}
    `;

        tbody.appendChild(row);
    });
}

// Edit modal (respects global + selection locks)
function openEditSWOModal(id) {
    const item = swoAllBundleItems.find(i => i.id == id);
    if (!item) return;

    /*
    if (Number(item.acc_no) === 0 || !swoCanEditExistingHere()) {
        alert('Editing is disabled for global/default items or selections.');
        return;
    }
*/
    editSwoItemId = id;
    document.getElementById('editSwoItemId').value = id;
    document.getElementById('editSwoCode').value = item.code || '';
    document.getElementById('editSwoDesc').value = item.desc || '';
    document.getElementById('editSwoOption').value = item.option || '';
    document.getElementById('editSwoCriteria1').value = item.criteria_1 || '';
    document.getElementById('editSwoCriteria2').value = item.criteria_2 || '';

    document.getElementById('editSwoItemModal').style.display = 'block';
}

async function updateSwoItem() {
    const item = swoAllBundleItems.find(i => i.id == editSwoItemId);
    /*
    if (!item || Number(item.acc_no) === 0 || !swoCanEditExistingHere()) {
        alert('Editing is disabled for global/default items or selections.');
        return;
    }
*/
    const code = document.getElementById('editSwoCode').value.trim();
    const desc = document.getElementById('editSwoDesc').value.trim();
    const option = document.getElementById('editSwoOption').value;
    const criteria1 = document.getElementById('editSwoCriteria1').value.trim();
    const criteria2 = document.getElementById('editSwoCriteria2').value.trim();

    try {
        const res = await fetch('../modules/swo/updateSwoBundleItem.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                id: editSwoItemId,
                code,
                desc,
                option,
                criteria_1: criteria1,
                criteria_2: criteria2
            })
        });
        const result = await res.json();

        if (result.success) {
            const idx = swoAllBundleItems.findIndex(i => i.id == editSwoItemId);
            if (idx !== -1) {
                swoAllBundleItems[idx] = { ...swoAllBundleItems[idx], code, desc, option, criteria_1: criteria1, criteria_2: criteria2 };
            }
            renderSWOBundleItems(getSelectedSwoBundleId());
            closeModal('editSwoItemModal');
            alert('SWO item updated successfully');
        } else {
            alert(result.message);
        }
    } catch (err) {
        console.error('Update error:', err);
    }
}

// Delete (respects global + selection locks)
function openSwoDeleteModal(id) {
    const item = swoAllBundleItems.find(i => i.id == id);
    /*
    if ((item && Number(item.acc_no) === 0) || !swoCanEditExistingHere()) {
        alert('Deleting is disabled for global/default items or selections.');
        return;
    }
        */
    deleteSwoItemId = id;
    document.getElementById('deleteSwoItemModal').style.display = 'block';
}

async function confirmDeleteSwoItem() {
    const item = swoAllBundleItems.find(i => i.id == deleteSwoItemId);
    /*
    if ((item && Number(item.acc_no) === 0) || !swoCanEditExistingHere()) {
        alert('Deleting is disabled for global/default items or selections.');
        return;
    }
*/
    try {
        const res = await fetch('../modules/swo/deleteSwoBundleItem.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: deleteSwoItemId })
        });
        const result = await res.json();

        if (result.success) {
            alert('SWO item deleted successfully');
            swoAllBundleItems = swoAllBundleItems.filter(i => i.id != deleteSwoItemId);
            renderSWOBundleItems(getSelectedSwoBundleId());
            closeModal('deleteSwoItemModal');
        } else {
            alert(result.message);
        }
    } catch (err) {
        console.error('SWO Delete error:', err);
        alert('An error occurred while deleting the item.');
    }
}

/* -----------------------------
   Add items (always allowed)
-------------------------------*/

async function addSwoBundleItem() {
    const code = document.getElementById('swo-bundle-code').value.trim();
    const desc = document.getElementById('swo-bundle-desc').value.trim();
    const option = document.getElementById('swo-bundle-option').value;
    const bundleId = getSelectedSwoBundleId();

    if (!bundleId) {
        alert('Please select a bundle ID first.');
        return;
    }

    try {
        const res = await fetch('../modules/swo/addSwoBundleItem.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                bundle_id: bundleId,
                code,
                desc,
                option,
                criteria_1: '',
                criteria_2: ''
            })
        });
        const result = await res.json();

        if (result.success) {
            alert('SWO item added successfully');
            const created = result.data || {
                id: Date.now(),
                bundle_id: bundleId,
                code,
                desc,
                option,
                criteria_1: '',
                criteria_2: '',
                acc_no: undefined
            };
            created.bundle_id = created.bundle_id || bundleId;

            swoAllBundleItems.push(created);
            renderSWOBundleItems(bundleId);

            document.getElementById('swo-bundle-code').value = '';
            document.getElementById('swo-bundle-desc').value = '';
            document.getElementById('swo-bundle-option').value = '';
        } else {
            alert(result.message);
        }
    } catch (err) {
        console.error('Error adding swo item:', err);
    }
}

/* -----------------------------
   Entry points / listeners
-------------------------------*/

function openSelectSwoBundle() {
    // Reset selects + table
    for (let i = 1; i <= 5; i++) {
        const sel = document.getElementById(`swo-level${i}`);
        if (sel) {
            sel.value = '';
            if (i > 1) sel.innerHTML = '<option value="">Select...</option>';
        }
    }
    const tbody = document.querySelector('#list-of-swo-bundle-items tbody');
    if (tbody) {
        tbody.innerHTML = `<tr><td colspan="8" style="text-align:center;">Select a bundle to view items</td></tr>`;
    }
    openModal('select-swo-bundle');
}

swoSelects.forEach((select, index) => {
    select.addEventListener('change', () => handleSwoChange(index));
});

// Add a picked item into the CURRENT SWO bundle
// Usage examples:
//   addToSwoBundle('ITEM001', 'Gauze Pads 10s');
//   addToSwoBundle('ITEM002', 'Syringe 5ml', 'PURCHASE', 'sterile', 'individually packed');
async function addToSwoBundle(code, desc, option = 'PURCHASE', criteria1 = '', criteria2 = '') {
    const bundleId = getSelectedSwoBundleId();
    if (!bundleId) {
        alert('Please select a SWO bundle first.');
        return;
    }

    code = String(code || '').trim();
    desc = String(desc || '').trim();
    option = String(option || 'PURCHASE').trim();
    criteria1 = String(criteria1 || '').trim();
    criteria2 = String(criteria2 || '').trim();

    if (!code || !desc) {
        alert('Code and Description are required.');
        return;
    }

    // Prevent simple duplicates inside the same bundle (same code+desc)
    const hasDuplicate = swoAllBundleItems.some(it =>
        String(it.bundle_id) === String(bundleId) &&
        String((it.code || '')).toLowerCase() === code.toLowerCase() &&
        String((it.desc || '')).toLowerCase() === desc.toLowerCase()
    );
    if (hasDuplicate) {
        alert('This item already exists in the selected SWO bundle.');
        return;
    }

    const payload = {
        bundle_id: bundleId,
        code,
        desc,
        option,
        criteria_1: criteria1,
        criteria_2: criteria2
    };

    try {
        const res = await fetch('../modules/swo/addSwoBundleItem.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const response = await res.json();

        if (response.success) {
            // server returns: { id, bundle_id, code, desc, option, criteria_1, criteria_2 }
            const created = response.data || {
                id: Date.now(),
                bundle_id: bundleId,
                code,
                desc,
                option,
                criteria_1: criteria1,
                criteria_2: criteria2,
                acc_no: undefined
            };

            swoAllBundleItems.push(created);
            renderSWOBundleItems(bundleId);
            alert('SWO bundle item added successfully');
            // close any picker modal if you have one:
            // closeModal('swo-search-proc-bundle');
        } else {
            alert(response.message || 'Failed to add item to SWO bundle.');
        }
    } catch (err) {
        console.error('Error adding to SWO bundle:', err);
        alert('An error occurred while adding the item.');
    }
}


// Initial load
loadSwoBundleOptions();
loadSwoBundleItems();
