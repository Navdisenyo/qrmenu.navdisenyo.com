const Service = require('node-windows').Service;
const path = require('path');

// Create a new Windows Service object
const svc = new Service({
  name: 'FoodScanPrintAgent',
  description: 'FoodScan POS Enterprise Thermal Printing Background Agent',
  script: path.join(__dirname, 'src', 'index.js'),
  env: [
    {
      name: 'NODE_ENV',
      value: 'production'
    }
  ]
});

// Listen for the "install" event, which indicates the service is installed
svc.on('install', () => {
  console.log('FoodScan Print Agent service installed successfully.');
  console.log('Starting the service...');
  svc.start();
});

// Handle errors
svc.on('alreadyinstalled', () => {
  console.log('Service is already installed.');
});

svc.on('invalidinstallation', () => {
  console.error('Invalid service installation detected.');
});

svc.on('error', (err) => {
  console.error('Service installation error:', err);
});

console.log('Installing FoodScan Print Agent as Windows Background Service...');
svc.install();
