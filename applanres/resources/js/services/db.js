import Dexie from 'dexie';

export const db = new Dexie('FoodScanOfflineDB');

db.version(2).stores({
    products: 'id, name, status, item_category_id', // Indexed fields
    categories: 'id, name, status',
    tables: 'id, name, status, branch_id',
    customers: 'id, name, email, phone',
    orders: 'uuid, branch_id, device_id, sync_status, offline_created_at',
    sync_queue: '++id, action, payload, status, created_at',
    branch_settings: 'branch_id, settings_json'
});

export default db;
