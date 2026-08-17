import PrintQueueService from "./PrintQueueService";
import { Dialog } from '@capacitor/dialog';

const isCapacitor = () => window.Capacitor !== undefined && typeof window.Capacitor.isNativePlatform === 'function' && window.Capacitor.isNativePlatform();
const isAndroid = () => /Android/i.test(navigator.userAgent) || isCapacitor();
const isMobile = () => /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) || isCapacitor();

// Desktop = not any kind of mobile/android/capacitor device
const isDesktop = () => !isMobile() && !isAndroid();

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
            this.handleFallback(fallbackUrl);
        }
    },

    handleFallback(fallbackUrl) {
        if (isCapacitor()) {
            Dialog.alert({
                title: 'Printer Alert',
                message: 'Failed to print via RawBT. Please make sure the RawBT Printer app is installed, configured, and running on this device.'
            });
        } else {
            window.location.href = fallbackUrl;
        }
    },

    /**
     * Print Invoice only.
     * Desktop/PC: prints via iframe (PrintQueueService).
     * Mobile/Android: uses RawBT intent, unchanged.
     */
    printInvoice(orderId, fallbackFn = null) {
        // ── DESKTOP / PC BROWSER ──────────────────────────────────────────────
        if (isDesktop()) {
            PrintQueueService.printInvoiceOnly(orderId).catch(err => {
                console.error("PrintQueueService printInvoiceOnly failed:", err);
            });
            return;
        }

        // ── MOBILE: small-screen (< 1024px) — redirect to KOT instead ────────
        if (window.innerWidth < 1024) {
            return this.printKOT(orderId, null, fallbackFn);
        }

        // ── ANDROID / RawBT ───────────────────────────────────────────────────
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
                    this.handleFallback(fallbackUrl);
                });
        } else {
            // Other mobile browsers (non-Android)
            if (fallbackFn) {
                fallbackFn();
            } else {
                window.open(window.location.origin + `/admin/print/invoice/${orderId}`, '_blank');
            }
        }
    },

    /**
     * Print KOT only.
     * Desktop/PC: prints via KOT iframe (PrintQueueService).
     * Mobile/Android: uses RawBT intent, unchanged.
     */
    printKOT(orderId, batchIndex = null, fallbackFn = null) {
        // ── DESKTOP / PC BROWSER ──────────────────────────────────────────────
        if (isDesktop()) {
            PrintQueueService.printKOTOnly(orderId, batchIndex).catch(err => {
                console.error("PrintQueueService printKOTOnly failed:", err);
            });
            return;
        }

        // ── ANDROID / RawBT ───────────────────────────────────────────────────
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
                    this.handleFallback(fallbackUrl);
                });
        } else {
            // Other mobile browsers (non-Android)
            if (fallbackFn) {
                fallbackFn();
            } else {
                let url = `/admin/print/kot/${orderId}`;
                if (batchIndex !== null) {
                    url += `?batch=${batchIndex}`;
                }
                window.open(window.location.origin + url, '_blank');
            }
        }
    },

    /**
     * Print Invoice + KOT sequentially (Bill & KOT).
     * Desktop/PC: prints sequentially via off-screen iframes (PrintQueueService).
     * Mobile/Android: uses RawBT intent, unchanged.
     */
    printInvoiceAndKOT(orderId, fallbackFn = null) {
        // ── DESKTOP / PC BROWSER ──────────────────────────────────────────────
        if (isDesktop()) {
            PrintQueueService.printInvoiceAndKOT(orderId).catch(err => {
                console.error("PrintQueueService printInvoiceAndKOT failed:", err);
            });
            return;
        }

        // ── MOBILE: small-screen (< 1024px) — KOT only ───────────────────────
        if (window.innerWidth < 1024) {
            return this.printKOT(orderId, null, fallbackFn);
        }

        // ── ANDROID / RawBT ───────────────────────────────────────────────────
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
                    this.handleFallback(fallbackInvoiceUrl);
                });
        } else {
            // Other mobile browsers (non-Android)
            window.open(window.location.origin + `/admin/print/invoice/${orderId}`, '_blank');
            setTimeout(() => {
                window.open(window.location.origin + `/admin/print/kot/${orderId}`, '_blank');
            }, 1500);
        }
    }
}
