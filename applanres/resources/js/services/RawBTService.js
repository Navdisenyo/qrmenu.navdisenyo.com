import PrintQueueService from "./PrintQueueService";

const isAndroid = () => /Android/i.test(navigator.userAgent);
const isMobile = () => /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);

export default {
    print(text, fallbackUrl) {
        this.printWithCurrentWindow(text, fallbackUrl);
    },

    printWithCurrentWindow(text, fallbackUrl) {
        try {
            // Replace formatting tags with ESC/POS binary commands
            const formattedText = text
                .replace(/\{reset\}/g, '\x1b\x40')
                .replace(/\{center\}/g, '\x1b\x61\x01')
                .replace(/\{\/center\}/g, '\x1b\x61\x00')
                .replace(/\{bold\}/g, '\x1b\x45\x01')
                .replace(/\{\/bold\}/g, '\x1b\x45\x00')
                .replace(/\{cut\}/g, '\x1d\x56\x42\x00');

            // UTF-8 safe base64 encoding
            const encodedText = btoa(unescape(encodeURIComponent(formattedText)));
            
            const intentUrl = `intent:base64,${encodedText}#Intent;scheme=rawbt;package=ru.a402d.rawbtprinter;S.browser_fallback_url=${encodeURIComponent(fallbackUrl)};end;`;
            
            window.location.href = intentUrl;
        } catch (err) {
            console.error("RawBT print failed:", err);
            window.location.href = fallbackUrl;
        }
    },

    printInvoice(orderId, fallbackFn = null) {
        if (isAndroid()) {
            const printUrl = `/admin/rawbt/invoice/${orderId}`;
            const fallbackUrl = window.location.origin + `/admin/print/invoice/${orderId}`;
            
            fetch(printUrl)
                .then(res => {
                    if (!res.ok) throw new Error("HTTP error " + res.status);
                    return res.text();
                })
                .then(text => {
                    this.printWithCurrentWindow(text, fallbackUrl);
                })
                .catch(err => {
                    console.error("Fetch rawbt invoice text failed:", err);
                    window.location.href = fallbackUrl;
                });
        } else {
            if (fallbackFn) {
                fallbackFn();
            } else {
                window.open(window.location.origin + `/admin/print/invoice/${orderId}`, '_blank');
            }
        }
    },

    printKOT(orderId, batchIndex = null, fallbackFn = null) {
        if (isAndroid()) {
            let printUrl = `/admin/rawbt/kot/${orderId}`;
            let fallbackUrl = window.location.origin + `/admin/print/kot/${orderId}`;
            if (batchIndex !== null) {
                printUrl += `?batch=${batchIndex}`;
                fallbackUrl += `?batch=${batchIndex}`;
            }
            
            fetch(printUrl)
                .then(res => {
                    if (!res.ok) throw new Error("HTTP error " + res.status);
                    return res.text();
                })
                .then(text => {
                    this.printWithCurrentWindow(text, fallbackUrl);
                })
                .catch(err => {
                    console.error("Fetch rawbt KOT text failed:", err);
                    window.location.href = fallbackUrl;
                });
        } else {
            if (fallbackFn) {
                fallbackFn();
            } else {
                if (isMobile()) {
                    let url = `/admin/print/kot/${orderId}`;
                    if (batchIndex !== null) {
                        url += `?batch=${batchIndex}`;
                    }
                    window.open(window.location.origin + url, '_blank');
                } else {
                    PrintQueueService.printKOTOnly(orderId).catch(err => {
                        console.error(err);
                    });
                }
            }
        }
    },

    printInvoiceAndKOT(orderId, fallbackFn = null) {
        if (isAndroid()) {
            const printInvoiceUrl = `/admin/rawbt/invoice/${orderId}`;
            const fallbackInvoiceUrl = window.location.origin + `/admin/print/invoice/${orderId}`;
            const printKotUrl = `/admin/rawbt/kot/${orderId}`;
            const fallbackKotUrl = window.location.origin + `/admin/print/kot/${orderId}`;
            
            fetch(printInvoiceUrl)
                .then(res => {
                    if (!res.ok) throw new Error("HTTP error " + res.status);
                    return res.text();
                })
                .then(invoiceText => {
                    this.printWithCurrentWindow(invoiceText, fallbackInvoiceUrl);
                    
                    setTimeout(() => {
                        fetch(printKotUrl)
                            .then(res => {
                                if (!res.ok) throw new Error("HTTP error " + res.status);
                                return res.text();
                            })
                            .then(kotText => {
                                this.printWithCurrentWindow(kotText, fallbackKotUrl);
                            })
                            .catch(err => {
                                console.error("Fetch rawbt KOT failed in sequence:", err);
                            });
                    }, 1500);
                })
                .catch(err => {
                    console.error("Fetch rawbt invoice failed in sequence:", err);
                    window.location.href = fallbackInvoiceUrl;
                });
        } else {
            if (fallbackFn) {
                fallbackFn();
            } else {
                if (isMobile()) {
                    window.open(window.location.origin + `/admin/print/invoice/${orderId}`, '_blank');
                    setTimeout(() => {
                        window.open(window.location.origin + `/admin/print/kot/${orderId}`, '_blank');
                    }, 1000);
                } else {
                    PrintQueueService.printInvoiceAndKOT(orderId).catch(err => {
                        console.error(err);
                    });
                }
            }
        }
    }
}
