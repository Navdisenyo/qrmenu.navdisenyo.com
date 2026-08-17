const axios = require('axios');
const os = require('os');
const logger = require('./Logger');
const WebSocketClient = require('./WebSocketClient');
const PrinterManager = require('./PrinterManager');
const EscPosBuilder = require('./EscPosBuilder');
const offlineQueue = require('./OfflineQueue');

class PrintAgent {
  constructor(config) {
    this.config = config;
    this.wsClient = new WebSocketClient(this);
    this.heartbeatInterval = null;
    this.isProcessingQueue = false;
  }

  async start() {
    logger.info(`Starting FoodScan Print Agent...`);
    logger.info(`Branch ID: ${this.config.branchId}`);
    logger.info(`Server URL: ${this.config.apiUrl}`);

    // 1. Initial agent registration / authentication with Laravel
    const registered = await this.registerWithServer();
    if (!registered) {
      logger.error('Failed to register agent. Exit process.');
      process.exit(1);
    }

    // 2. Discover local printers
    const printers = await PrinterManager.discoverPrinters();
    logger.info(`Discovered ${printers.length} local printer(s):`, printers.map(p => p.name));

    // 3. Connect to WebSockets for instant jobs
    this.wsClient.connect();

    // 4. Start heartbeat loop
    this.startHeartbeat(printers);

    // 5. Pull and process any pending jobs (catch up on startup)
    await this.processPendingJobs();

    // 6. Start offline queue processing loop
    this.startOfflineQueueProcessor();
  }

  async registerWithServer() {
    try {
      logger.info('Registering with FoodScan server...');
      const response = await axios.post(`${this.config.apiUrl}/api/admin/print-agent/register`, {
        branch_id: this.config.branchId,
        name: this.config.agentName,
        agent_version: '1.0.0',
        ip_address: this.getLocalIp(),
        hostname: os.hostname(),
        token: this.config.token
      }, {
        headers: {
          'x-api-key': this.config.apiKey,
          'Content-Type': 'application/json'
        }
      });

      if (response.data && response.data.status) {
        const data = response.data.data;
        logger.info(`Agent registered successfully. ID: ${data.id}`);
        
        // If we didn't have a token, save it (on first install)
        if (!this.config.token) {
          logger.info(`IMPORTANT: Generated token is ${data.token}. Save this in your .env file!`);
          this.config.token = data.token;
        }
        return true;
      }
    } catch (e) {
      logger.error(`Registration error: ${e.response ? JSON.stringify(e.response.data) : e.message}`);
    }
    return false;
  }

  startHeartbeat(discoveredPrinters) {
    const sendHeartbeat = async () => {
      try {
        await axios.post(`${this.config.apiUrl}/api/admin/print-agent/heartbeat`, {
          token: this.config.token,
          ip_address: this.getLocalIp(),
          hostname: os.hostname(),
          printer_list: discoveredPrinters
        }, {
          headers: {
            'x-api-key': this.config.apiKey,
            'Content-Type': 'application/json'
          }
        });
        logger.info('Heartbeat status transmitted successfully.');
      } catch (e) {
        logger.error(`Heartbeat error: ${e.message}`);
      }
    };

    // Run immediately and then every 20 seconds
    sendHeartbeat();
    this.heartbeatInterval = setInterval(sendHeartbeat, 20000);
  }

  async processPendingJobs() {
    try {
      logger.info('Polling server for pending print jobs...');
      const response = await axios.get(`${this.config.apiUrl}/api/admin/print-job`, {
        params: {
          branch_id: this.config.branchId,
          status: 'pending'
        },
        headers: {
          'x-api-key': this.config.apiKey,
          'Authorization': `Bearer ${this.config.token}`
        }
      });

      if (response.data && response.data.status) {
        const jobs = response.data.data.data || [];
        logger.info(`Found ${jobs.length} pending jobs.`);
        for (const job of jobs) {
          await this.processJob(job);
        }
      }
    } catch (e) {
      logger.error(`Error pulling pending jobs: ${e.message}`);
    }
  }

  async processJob(job) {
    logger.info(`Processing Job ID ${job.id} (${job.type})`);
    
    // Update status to processing on Laravel
    await this.reportJobStatus(job.id, 'processing');

    try {
      // 1. Build the ESC/POS commands
      const compiledPrinter = await EscPosBuilder.build(job);
      if (!compiledPrinter) {
        throw new Error('Failed to build ESC/POS compiled commands.');
      }

      // 2. Print directly to hardware interface
      await PrinterManager.print(job.payload.printer, compiledPrinter);

      // 3. Mark success
      logger.info(`Job ID ${job.id} printed successfully.`);
      await this.reportJobStatus(job.id, 'printed');

      // If this was an offline job, remove it
      offlineQueue.remove(job.id);
    } catch (err) {
      logger.error(`Failed to print Job ID ${job.id}: ${err.message}`);
      
      // Save to local offline queue for automatic retry
      offlineQueue.enqueue(job);

      // Report failure back to Laravel
      await this.reportJobStatus(job.id, 'failed', err.message);
    }
  }

  async reportJobStatus(jobId, status, errorMessage = null) {
    try {
      await axios.post(`${this.config.apiUrl}/api/admin/print-job/${jobId}/status`, {
        status,
        error_message: errorMessage,
        token: this.config.token
      }, {
        headers: {
          'x-api-key': this.config.apiKey,
          'Content-Type': 'application/json'
        }
      });
    } catch (e) {
      logger.error(`Failed to report status for Job ID ${jobId} (${status}): ${e.message}`);
    }
  }

  startOfflineQueueProcessor() {
    setInterval(async () => {
      if (this.isProcessingQueue || offlineQueue.length() === 0) return;

      this.isProcessingQueue = true;
      logger.info(`Offline queue processor active: ${offlineQueue.length()} job(s) pending.`);

      const job = offlineQueue.peek();
      if (job) {
        logger.info(`Retrying offline Job ID ${job.id} from local cache...`);
        
        try {
          const compiledPrinter = await EscPosBuilder.build(job);
          await PrinterManager.print(job.payload.printer, compiledPrinter);
          
          logger.info(`Offline Job ID ${job.id} recovered and printed successfully!`);
          offlineQueue.remove(job.id);
          await this.reportJobStatus(job.id, 'printed');
        } catch (e) {
          logger.error(`Offline retry failed for Job ID ${job.id}: ${e.message}`);
          // Move to end of queue to prevent blocking
          offlineQueue.dequeue();
          offlineQueue.enqueue(job);
        }
      }

      this.isProcessingQueue = false;
    }, 15000); // Process queue every 15 seconds
  }

  getWebSocketUrl() {
    const url = new URL(this.config.apiUrl);
    const protocol = url.protocol === 'https:' ? 'wss:' : 'ws:';
    const port = this.config.wsPort ? `:${this.config.wsPort}` : '';
    
    // Support Reverb websocket URL handshake structure
    return `${protocol}//${url.hostname}${port}/app/${this.config.wsKey}?protocol=7&client=js&version=7.0.3&flash=false`;
  }

  getLocalIp() {
    const interfaces = os.networkInterfaces();
    for (const name of Object.keys(interfaces)) {
      for (const iface of interfaces[name]) {
        if (iface.family === 'IPv4' && !iface.internal) {
          return iface.address;
        }
      }
    }
    return '127.0.0.1';
  }
}

module.exports = PrintAgent;
