const { ThermalPrinter, PrinterTypes, CharacterSet } = require('node-thermal-printer');
const logger = require('./Logger');

class EscPosBuilder {
  /**
   * Build printing instructions for node-thermal-printer based on job role.
   */
  async build(job) {
    const { printer, type, payload } = job;
    const width = printer.width === '58mm' ? 32 : 48;

    // We instantiate a virtual printer using the library to compile the buffer
    const tPrinter = new ThermalPrinter({
      type: PrinterTypes.EPSON, // Default ESC/POS
      characterSet: CharacterSet[printer.charset] || CharacterSet.PC437_USA,
      width: width
    });

    if (type === 'invoice') {
      this.formatInvoice(tPrinter, payload, width);
    } else if (type === 'kot') {
      this.formatKot(tPrinter, payload, width);
    } else {
      logger.warn(`Unknown print job type: ${type}`);
      return null;
    }

    return tPrinter;
  }

  formatInvoice(printer, data, cols) {
    const { meta, order, items, totals, payments } = data;

    // Header (Center aligned)
    printer.alignCenter();
    printer.bold(true);
    printer.setTextDoubleHeight();
    printer.setTextDoubleWidth();
    printer.println(meta.company_name);
    printer.setTextNormal();
    printer.bold(false);

    if (meta.company_address) printer.println(meta.company_address);
    if (meta.company_phone) printer.println(`Tel: ${meta.company_phone}`);
    if (meta.branch_name && meta.branch_name !== meta.company_name) {
      printer.println(`Branch: ${meta.branch_name}`);
    }
    printer.println(this.divider('-', cols));

    // Order Meta (Left aligned)
    printer.alignLeft();
    printer.println(`Invoice: #${order.order_serial_no}`);
    printer.println(`Date:    ${order.order_datetime}`);
    if (order.dining_table) {
      printer.println(`Table:   ${order.dining_table}`);
    }
    printer.println(`Type:    ${order.order_type}`);
    printer.println(`Customer: ${order.customer_name}`);
    printer.println(this.divider('-', cols));

    // Item Headers
    // Description | Qty | Total
    printer.bold(true);
    if (cols === 32) {
      printer.println('Item             Qty      Price');
    } else {
      printer.println('Item Description           Qty     Price   Total');
    }
    printer.bold(false);
    printer.println(this.divider('-', cols));

    // Items
    items.forEach(item => {
      let qtyStr = item.quantity.toString();
      let priceStr = item.price.toFixed(2);
      let totalStr = item.total_price.toFixed(2);

      if (cols === 32) {
        // 58mm Layout
        // Item Name
        printer.println(item.name.substring(0, cols));
        // Sub-details / variations
        this.printModifiers(printer, item);
        
        // Qty / Price row
        let qtyCol = qtyStr.padEnd(8);
        let priceCol = priceStr.padStart(24 - qtyCol.length);
        printer.println(`  ${qtyCol}${priceCol}`);
      } else {
        // 80mm Layout
        // Full aligned row
        let nameMax = 25;
        let namePart = item.name.substring(0, nameMax).padEnd(nameMax);
        let qtyPart = qtyStr.padStart(5);
        let pricePart = priceStr.padStart(8);
        let totalPart = totalStr.padStart(10);
        printer.println(`${namePart}${qtyPart}${pricePart}${totalPart}`);
        
        // Overflow name printing if name was truncated
        if (item.name.length > nameMax) {
          printer.println(item.name.substring(nameMax));
        }

        // Sub-details / variations
        this.printModifiers(printer, item);
      }
    });

    printer.println(this.divider('-', cols));

    // Totals
    printer.alignRight();
    printer.println(`Subtotal: ${totals.subtotal.toFixed(2)}`);
    if (totals.total_tax > 0) {
      printer.println(`CGST: ${totals.cgst.toFixed(2)}`);
      printer.println(`SGST: ${totals.sgst.toFixed(2)}`);
    }
    if (totals.delivery_charge > 0) {
      printer.println(`Delivery Charge: ${totals.delivery_charge.toFixed(2)}`);
    }
    if (totals.extra_charge > 0) {
      printer.println(`Extra Charge: ${totals.extra_charge.toFixed(2)}`);
    }
    if (totals.discount > 0) {
      printer.println(`Discount: -${totals.discount.toFixed(2)}`);
    }
    if (totals.round_off !== 0) {
      printer.println(`Round-off: ${totals.round_off.toFixed(2)}`);
    }
    printer.bold(true);
    printer.println(`Grand Total: ${totals.total.toFixed(2)}`);
    printer.bold(false);
    printer.println(this.divider('-', cols));

    // Payments
    printer.alignLeft();
    payments.forEach(p => {
      printer.println(`Paid via: ${p.method} (${p.amount.toFixed(2)})`);
    });
    if (totals.change > 0) {
      printer.println(`Change:   ${totals.change.toFixed(2)}`);
    }
    printer.println(this.divider('-', cols));

    // Token if dining table
    if (order.token) {
      printer.alignCenter();
      printer.bold(true);
      printer.setTextDoubleHeight();
      printer.println(`TOKEN #${order.token}`);
      printer.setTextNormal();
      printer.bold(false);
      printer.println(this.divider('-', cols));
    }

    // Footer
    printer.alignCenter();
    printer.println('Thank you! Visit again!');
    printer.println(`Powered by FoodScan POS`);
    
    // Cut paper and open cash drawer
    printer.cut();
    printer.cashdraw();
  }

  formatKot(printer, data, cols) {
    const { order, items } = data;

    // Header
    printer.alignCenter();
    printer.bold(true);
    printer.setTextDoubleHeight();
    printer.println('** KITCHEN ORDER **');
    printer.setTextNormal();
    printer.bold(false);
    printer.println(this.divider('-', cols));

    // Order info
    printer.alignLeft();
    printer.println(`KOT ID:  #${order.order_serial_no}`);
    printer.println(`Time:    ${order.order_datetime}`);
    if (order.dining_table) {
      printer.bold(true);
      printer.println(`TABLE:   ${order.dining_table}`);
      printer.bold(false);
    }
    printer.println(`Type:    ${order.order_type}`);
    if (order.pos_payment_note) {
      printer.println(`Source:  ${order.pos_payment_note}`);
    }
    printer.println(this.divider('-', cols));

    // KOT Table Items
    printer.bold(true);
    if (cols === 32) {
      printer.println('Qty  Item Description');
    } else {
      printer.println('Qty     Item Description');
    }
    printer.bold(false);
    printer.println(this.divider('-', cols));

    items.forEach(item => {
      let qtyStr = `${item.quantity}x`.padEnd(cols === 32 ? 5 : 8);
      printer.bold(true);
      printer.print(qtyStr);
      printer.println(item.name.substring(0, cols - qtyStr.length));
      printer.bold(false);

      if (item.name.length > cols - qtyStr.length) {
        printer.println(' '.repeat(qtyStr.length) + item.name.substring(cols - qtyStr.length));
      }

      this.printModifiers(printer, item);
    });

    printer.println(this.divider('-', cols));

    // Big token print at the bottom of KOT
    if (order.token) {
      printer.alignCenter();
      printer.bold(true);
      printer.setTextDoubleHeight();
      printer.setTextDoubleWidth();
      printer.println(`TOKEN: #${order.token}`);
      printer.setTextNormal();
      printer.bold(false);
      printer.println(this.divider('=', cols));
    }

    printer.cut();
  }

  printModifiers(printer, item) {
    if (item.variations && item.variations.length > 0) {
      item.variations.forEach(v => {
        printer.println(`  - ${v}`);
      });
    }
    if (item.extras && item.extras.length > 0) {
      printer.println(`  - Extras: ${item.extras.join(', ')}`);
    }
    if (item.instruction) {
      printer.italic(true);
      printer.println(`  * Inst: ${item.instruction}`);
      printer.italic(false);
    }
  }

  divider(char, cols) {
    return char.repeat(cols);
  }
}

module.exports = new EscPosBuilder();
