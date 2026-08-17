const Service = require('node-windows').Service;
const path = require('path');

const svc = new Service({
  name: 'FoodScanPrintAgent',
  script: path.join(__dirname, 'src', 'index.js')
});

svc.on('uninstall', () => {
  console.log('FoodScan Print Agent service uninstalled completely.');
});

svc.on('error', (err) => {
  console.error('Service uninstallation error:', err);
});

console.log('Uninstalling FoodScan Print Agent Windows Background Service...');
svc.uninstall();
