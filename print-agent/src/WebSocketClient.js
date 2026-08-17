const WebSocket = require('ws'); // standard ws client is extremely light and stable
const axios = require('axios');
const logger = require('./Logger');

class WebSocketClient {
  constructor(agent) {
    this.agent = agent;
    this.ws = null;
    this.reconnectTimeout = 1000;
    this.pingInterval = null;
  }

  connect() {
    const wsUrl = this.agent.getWebSocketUrl();
    logger.info(`Connecting to WebSocket server: ${wsUrl}`);

    this.ws = new WebSocket(wsUrl);

    this.ws.on('open', () => {
      logger.info('WebSocket connection established successfully.');
      this.reconnectTimeout = 1000; // Reset reconnect timer

      // Subscribe to branch-specific private channel
      this.subscribe();

      // Start ping heartbeat
      this.startPing();
    });

    this.ws.on('message', (rawData) => {
      try {
        const message = JSON.parse(rawData);
        this.handleMessage(message);
      } catch (e) {
        logger.error(`Error parsing incoming WS message: ${e.message}`, rawData);
      }
    });

    this.ws.on('close', (code, reason) => {
      logger.warn(`WebSocket connection closed (code: ${code}, reason: ${reason}). Retrying...`);
      this.cleanup();
      this.scheduleReconnect();
    });

    this.ws.on('error', (err) => {
      logger.error(`WebSocket connection error: ${err.message}`);
      this.cleanup();
      this.scheduleReconnect();
    });
  }

  subscribe() {
    const branchId = this.agent.config.branchId;
    const channelName = `branch.${branchId}`;

    logger.info(`Subscribing to channel: ${channelName}`);

    // Pusher/Reverb standard subscription frame
    const frame = {
      event: 'pusher:subscribe',
      data: {
        channel: channelName
      }
    };

    this.ws.send(JSON.stringify(frame));
  }

  handleMessage(message) {
    // Reverb / Pusher heartbeat ping
    if (message.event === 'pusher:ping') {
      this.ws.send(JSON.stringify({ event: 'pusher:pong' }));
      return;
    }

    if (message.event === 'print.job.dispatched') {
      const data = typeof message.data === 'string' ? JSON.parse(message.data) : message.data;
      if (data && data.job) {
        logger.info(`Instant WebSocket print job received: Job ID ${data.job.id} (${data.job.type})`);
        this.agent.processJob(data.job);
      }
    }
  }

  startPing() {
    this.pingInterval = setInterval(() => {
      if (this.ws && this.ws.readyState === WebSocket.OPEN) {
        this.ws.send(JSON.stringify({ event: 'pusher:ping' }));
      }
    }, 30000); // 30 seconds interval
  }

  cleanup() {
    if (this.pingInterval) {
      clearInterval(this.pingInterval);
      this.pingInterval = null;
    }
  }

  scheduleReconnect() {
    logger.info(`Scheduling WebSocket reconnect in ${this.reconnectTimeout}ms`);
    setTimeout(() => {
      // Exponential backoff
      this.reconnectTimeout = Math.min(this.reconnectTimeout * 2, 30000);
      this.connect();
    }, this.reconnectTimeout);
  }
}

module.exports = WebSocketClient;
