const fs = require('fs');
const path = require('path');

class Logger {
  constructor() {
    // Save logs in AppData or workspace folder
    const logDir = process.env.APPDATA 
      ? path.join(process.env.APPDATA, 'foodscan-print-agent', 'logs')
      : path.join(__dirname, '..', 'logs');

    if (!fs.existsSync(logDir)) {
      fs.mkdirSync(logDir, { recursive: true });
    }

    this.logFile = path.join(logDir, 'agent.log');
  }

  log(level, message, ...args) {
    const timestamp = new Date().toISOString();
    const formattedMessage = `[${timestamp}] [${level.toUpperCase()}] ${message} ${
      args.length ? JSON.stringify(args) : ''
    }`;

    // Console output with colors
    const colors = {
      info: '\x1b[32m',
      warn: '\x1b[33m',
      error: '\x1b[31m',
      reset: '\x1b[0m'
    };

    console.log(`${colors[level] || ''}${formattedMessage}${colors.reset}`);

    // Append to file
    try {
      fs.appendFileSync(this.logFile, formattedMessage + '\n', 'utf8');
    } catch (e) {
      console.error('Failed to write to log file:', e);
    }
  }

  info(msg, ...args) {
    this.log('info', msg, ...args);
  }

  warn(msg, ...args) {
    this.log('warn', msg, ...args);
  }

  error(msg, ...args) {
    this.log('error', msg, ...args);
  }
}

module.exports = new Logger();
