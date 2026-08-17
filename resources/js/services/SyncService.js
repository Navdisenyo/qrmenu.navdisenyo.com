import db from './db';
import axios from 'axios';
import { v4 as uuidv4 } from 'uuid';

class SyncService {
    constructor() {
        this.isOnline = navigator.onLine;
        window.addEventListener('online', () => this.handleConnectionChange(true));
        window.addEventListener('offline', () => this.handleConnectionChange(false));
    }

    handleConnectionChange(status) {
        this.isOnline = status;
        if (status) {
            this.syncOfflineOrders();
        }
    }

    async cacheMasterData(branchId) {
        if (!this.isOnline) return;

        try {
            // Fetch products, categories, tables, and settings for the branch
            const responses = await Promise.allSettled([
                axios.get(`admin/item?paginate=0`),
                axios.get(`admin/pos-category?paginate=0`),
                axios.get(`admin/dining-table?paginate=0`),
                axios.get(`admin/users?paginate=0&status=10`) 
            ]);

            const itemsRes = responses[0].status === 'fulfilled' ? responses[0].value : null;
            const categoriesRes = responses[1].status === 'fulfilled' ? responses[1].value : null;
            const tablesRes = responses[2].status === 'fulfilled' ? responses[2].value : null;
            const customersRes = responses[3].status === 'fulfilled' ? responses[3].value : null;

            await db.transaction('rw', db.products, db.categories, db.table('tables'), db.customers, async () => {
                if (itemsRes && itemsRes.data && itemsRes.data.data) {
                    await db.products.clear();
                    await db.products.bulkAdd(itemsRes.data.data);
                }
                
                if (categoriesRes && categoriesRes.data && categoriesRes.data.data) {
                    await db.categories.clear();
                    await db.categories.bulkAdd(categoriesRes.data.data);
                }

                if (tablesRes && tablesRes.data && tablesRes.data.data) {
                    await db.table('tables').clear();
                    await db.table('tables').bulkAdd(tablesRes.data.data);
                }

                if (customersRes && customersRes.data && customersRes.data.data) {
                    await db.customers.clear();
                    await db.customers.bulkAdd(customersRes.data.data);
                }
            });
            console.log("Master data cached successfully.");
        } catch (error) {
            console.error("Error caching master data:", error);
        }
    }

    async saveOrder(orderPayload) {
        if (this.isOnline) {
            // Try saving online first
            try {
                const response = await axios.post('/admin/pos', orderPayload);
                return response;
            } catch (error) {
                // If it fails due to network, fallback to offline
                if (!error.response) {
                    return await this.saveOrderOffline(orderPayload);
                }
                throw error;
            }
        } else {
            return await this.saveOrderOffline(orderPayload);
        }
    }

    async saveOrderOffline(orderPayload) {
        const uuid = uuidv4();
        orderPayload.uuid = uuid;

        const offlineOrder = {
            uuid: uuid,
            branch_id: orderPayload.branch_id,
            device_id: localStorage.getItem('device_id') || 'unknown',
            sync_status: 'pending',
            offline_created_at: new Date().toISOString(),
            payload: JSON.stringify(orderPayload)
        };

        await db.orders.add(offlineOrder);
        
        // Push to sync queue just in case
        await db.sync_queue.add({
            action: 'CREATE_ORDER',
            payload: JSON.stringify(orderPayload),
            status: 'pending',
            created_at: new Date().toISOString()
        });
        
        console.log(`Order ${uuid} saved offline.`);
        
        // Return a mock response structure to keep frontend logic intact
        return {
            data: {
                data: {
                    ...orderPayload,
                    id: `OFFLINE-${uuid.split('-')[0]}`,
                    order_serial_no: `OFF-${uuid.split('-')[0]}`,
                    status: 5, // ACCEPT
                    payment_status: 5, // PAID
                    is_offline: true
                },
                message: "Order saved offline successfully."
            }
        };
    }

    async syncOfflineOrders() {
        if (!this.isOnline) return;

        const pendingOrders = await db.orders.where('sync_status').equals('pending').toArray();
        if (pendingOrders.length === 0) return;

        console.log(`Syncing ${pendingOrders.length} offline orders...`);

        for (const order of pendingOrders) {
            try {
                const payload = JSON.parse(order.payload);
                await axios.post('/admin/pos', payload);
                
                await db.orders.update(order.uuid, { sync_status: 'synced', synced_at: new Date().toISOString() });
                console.log(`Order ${order.uuid} synced successfully.`);
            } catch (error) {
                console.error(`Failed to sync order ${order.uuid}:`, error);
                // Will retry on next sync cycle
            }
        }
    }
}

export default new SyncService();
