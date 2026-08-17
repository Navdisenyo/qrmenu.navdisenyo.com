require('dotenv').config();
const PrintAgent = require('./PrintAgent');
const PrinterManager = require('./PrinterManager');
const logger = require('./Logger');

const config = {
  apiUrl: process.env.API_URL || 'http://localhost:8000',
  apiKey: process.env.API_KEY || 'default_key',
  wsPort: process.env.WS_PORT || '8080',
  wsKey: process.env.WS_KEY || 'reverb_key',
  branchId: parseInt(process.env.BRANCH_ID || '1', 10),
  agentName: process.env.AGENT_NAME || 'FoodScan Print Agent',
  token: process.env.AGENT_TOKEN || null
};

// Check if running in test mode
if (process.argv.includes('--test')) {
  runPrinterSelfTest();
} else {
  // Boot the agent orchestrator
  const agent = new PrintAgent(config);
  agent.start().catch(err => {
    logger.error(`Critical agent boot error: ${err.message}`);
    process.exit(1);
  });
}

/**
 * Diagnostic utility for printers self-test.
 */
async function runPrinterSelfTest() {
  logger.info('=== FOODSCAN PRINT AGENT SELF TEST MODE ===');
  
  try {
    const printers = await PrinterManager.discoverPrinters();
    logger.info(`Discovered ${printers.length} local printer(s):`);
    
    printers.forEach((p, idx) => {
      logger.info(`  ${idx + 1}. [${p.name}] - Default: ${p.default} - Status: ${p.status}`);
    });

    if (printers.length === 0) {
      logger.warn('No local printers discovered. Make sure printers are connected and drivers installed.');
      return;
    }

    logger.info('Attempting diagnostic print on default printer...');
    const defaultPrinter = printers.find(p => p.default) || printers[0];

    const { ThermalPrinter, PrinterTypes } = require('node-thermal-printer');
    const tPrinter = new ThermalPrinter({
      type: PrinterTypes.EPSON,
      width: 48 // 80mm
    });

    tPrinter.alignCenter();
    tPrinter.bold(true);
    tPrinter.println('FOODSCAN PRINT AGENT');
    tPrinter.println('DIAGNOSTIC TEST PASS');
    tPrinter.bold(false);
    tPrinter.println('================================');
    tPrinter.alignLeft();
    tPrinter.println(`Platform:  ${process.platform}`);
    tPrinter.println(`Node.js:   ${process.version}`);
    tPrinter.println(`Printer:   ${defaultPrinter.name}`);
    tPrinter.println(`Timestamp: ${new Date().toISOString()}`);
    tPrinter.println('================================');
    tPrinter.alignCenter();
    tPrinter.println('USB/Local interface spooling is working.');
    tPrinter.cut();

    await PrinterManager.print({
      name: defaultPrinter.name,
      type: 'usb',
    }, tPrinter);

    logger.info('Diagnostic job spooled successfully! Check printer paper output.');
  } catch (e) {
    logger.error(`Self-test execution failed: ${e.message}`);
  }
}
