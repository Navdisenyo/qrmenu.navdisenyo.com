const net = require('net');
const logger = require('./Logger');

class PrinterManager {
  /**
   * Print raw ESC/POS buffer directly to the physical printer.
   */
  async print(printerConfig, compiledPrinter) {
    const { name, type, ip, port } = printerConfig;
    const buffer = compiledPrinter.getBuffer();

    if (type === 'lan' || type === 'wifi') {
      return this.printToLan(ip, port || 9100, buffer);
    } else if (type === 'usb') {
      return this.printToUsb(name, buffer, compiledPrinter);
    } else {
      throw new Error(`Unsupported printer type: ${type}`);
    }
  }

  /**
   * Send raw buffer directly over TCP socket to network printer.
   */
  printToLan(ip, port, buffer) {
    return new Promise((resolve, reject) => {
      logger.info(`Connecting to network printer at ${ip}:${port}`);
      
      const socket = new net.Socket();
      
      // Set short connection timeout for responsive status monitoring
      socket.setTimeout(5000);

      socket.connect(port, ip, () => {
        logger.info(`Connected to network printer, sending print buffer...`);
        socket.write(buffer, () => {
          logger.info(`Print buffer transmitted completely to network printer.`);
          socket.end();
          resolve(true);
        });
      });

      socket.on('error', (err) => {
        logger.error(`Network printer socket error at ${ip}:${port}: ${err.message}`);
        socket.destroy();
        reject(new Error(`Network printer unreachable: ${err.message}`));
      });

      socket.on('timeout', () => {
        logger.error(`Network printer connection timeout at ${ip}:${port}`);
        socket.destroy();
        reject(new Error(`Network printer connection timeout.`));
      });
    });
  }

  /**
   * Spool raw ESC/POS buffer to local USB printers.
   * Leverages windows spooler or direct file write depending on environment.
   */
  async printToUsb(printerName, buffer, compiledPrinter) {
    return new Promise((resolve, reject) => {
      logger.info(`Spooling job to USB printer: ${printerName}`);

      if (process.platform === 'win32') {
        // Windows direct spooling using node-thermal-printer built-in capabilities or raw command line helper
        try {
          // node-thermal-printer has a built-in printer package to talk to local spoolers
          compiledPrinter.execute((err) => {
            if (err) {
              logger.error(`USB spooler printing failed: ${err}`);
              reject(err);
            } else {
              logger.info(`USB spooler printing completed successfully.`);
              resolve(true);
            }
          });
        } catch (e) {
          logger.error(`Direct node-windows spool execution failed: ${e.message}`);
          reject(e);
        }
      } else {
        // Linux / macOS fallback using CUPS lp command
        const exec = require('child_process').exec;
        const tempFile = require('path').join(require('os').tmpdir(), `fs-job-${Date.now()}.bin`);
        
        try {
          require('fs').writeFileSync(tempFile, buffer);
          exec(`lp -d "${printerName}" -oraw "${tempFile}"`, (err, stdout, stderr) => {
            if (err) {
              logger.error(`CUPS print failed: ${err.message}`);
              reject(err);
            } else {
              logger.info(`CUPS print completed.`);
              resolve(true);
            }
            // Cleanup temp file safely
            try { require('fs').unlinkSync(tempFile); } catch (e) {}
          });
        } catch (e) {
          reject(e);
        }
      }
    });
  }

  /**
   * Discovers connected USB/Spooler printers on local OS.
   */
  async discoverPrinters() {
    if (process.platform === 'win32') {
      return new Promise((resolve) => {
        const exec = require('child_process').exec;
        // WMI query to fetch printer list on Windows
        exec('wmic printer get name,default,printerstatus /format:list', (err, stdout) => {
          if (err) {
            resolve([]);
            return;
          }
          const printers = [];
          const blocks = stdout.split(/\r\r\n\r\r\n/);
          blocks.forEach(block => {
            const lines = block.split(/\r\r\n/);
            const printer = {};
            lines.forEach(line => {
              const parts = line.split('=');
              if (parts.length === 2) {
                const key = parts[0].trim().toLowerCase();
                const val = parts[1].trim();
                printer[key] = val;
              }
            });
            if (printer.name) {
              printers.push({
                name: printer.name,
                default: printer.default === 'TRUE',
                status: printer.printerstatus === '3' ? 'Online' : 'Offline'
              });
            }
          });
          resolve(printers);
        });
      });
    } else {
      // Linux/macOS
      return new Promise((resolve) => {
        const exec = require('child_process').exec;
        exec('lpstat -p | awk \'{print $2}\'', (err, stdout) => {
          if (err) {
            resolve([]);
            return;
          }
          const printers = stdout.split('\n')
            .filter(name => name.trim().length > 0)
            .map(name => ({ name, default: false, status: 'Online' }));
          resolve(printers);
        });
      });
    }
  }
}

module.exports = new PrinterManager();
