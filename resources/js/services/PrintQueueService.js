import alertService from "./alertService";

let isPrinting = false;

export default {
    printInvoiceOnly(orderId) {
        if (isPrinting) {
            alertService.warning("A print job is already in progress.");
            return Promise.reject("Print job in progress");
        }

        isPrinting = true;
        alertService.info("Printing Invoice...");

        return new Promise((resolve, reject) => {
            let invoiceIframe = null;
            let invoiceTimeout = null;

            const cleanup = () => {
                window.removeEventListener("message", handleMessage);
                if (invoiceIframe && invoiceIframe.parentNode) {
                    invoiceIframe.parentNode.removeChild(invoiceIframe);
                }
                if (invoiceTimeout) clearTimeout(invoiceTimeout);
                isPrinting = false;
            };

            const finishPrint = () => {
                alertService.success("Invoice Printed");
                cleanup();
                resolve();
            };

            const handleMessage = (event) => {
                if (event.data && event.data.type === "PRINT_COMPLETED" && String(event.data.orderId) === String(orderId)) {
                    if (event.data.target === "invoice") {
                        finishPrint();
                    }
                }
            };

            window.addEventListener("message", handleMessage);

            invoiceIframe = document.createElement("iframe");
            invoiceIframe.style.position = "absolute";
            invoiceIframe.style.width = "1px";
            invoiceIframe.style.height = "1px";
            invoiceIframe.style.opacity = "0.01";
            invoiceIframe.style.left = "-9999px";
            invoiceIframe.style.top = "-9999px";
            invoiceIframe.style.border = "none";
            invoiceIframe.src = `/admin/print/invoice/${orderId}`;

            invoiceTimeout = setTimeout(() => {
                finishPrint();
            }, 2000);

            invoiceIframe.onerror = () => {
                alertService.error("Invoice Printing Failed");
                cleanup();
                reject("Invoice frame failed to load");
            };

            document.body.appendChild(invoiceIframe);
        });
    },

    printKOTOnly(orderId, batchIndex = null) {
        if (isPrinting) {
            alertService.warning("A print job is already in progress.");
            return Promise.reject("Print job in progress");
        }

        isPrinting = true;
        alertService.info("Printing KOT...");

        return new Promise((resolve, reject) => {
            let kotIframe = null;
            let kotTimeout = null;

            const cleanup = () => {
                window.removeEventListener("message", handleMessage);
                if (kotIframe && kotIframe.parentNode) {
                    kotIframe.parentNode.removeChild(kotIframe);
                }
                if (kotTimeout) clearTimeout(kotTimeout);
                isPrinting = false;
            };

            const finishPrint = () => {
                alertService.success("KOT Printed");
                cleanup();
                resolve();
            };

            const handleMessage = (event) => {
                if (event.data && event.data.type === "PRINT_COMPLETED" && String(event.data.orderId) === String(orderId)) {
                    if (event.data.target === "kot") {
                        finishPrint();
                    }
                }
            };

            window.addEventListener("message", handleMessage);

            kotIframe = document.createElement("iframe");
            kotIframe.style.position = "absolute";
            kotIframe.style.width = "1px";
            kotIframe.style.height = "1px";
            kotIframe.style.opacity = "0.01";
            kotIframe.style.left = "-9999px";
            kotIframe.style.top = "-9999px";
            kotIframe.style.border = "none";
            
            let url = `/admin/print/kot/${orderId}`;
            if (batchIndex !== null) {
                url += `?batch=${batchIndex}`;
            }
            kotIframe.src = url;

            kotTimeout = setTimeout(() => {
                finishPrint();
            }, 2000);

            kotIframe.onerror = () => {
                alertService.error("KOT Printing Failed");
                cleanup();
                reject("KOT frame failed to load");
            };

            document.body.appendChild(kotIframe);
        });
    },

    printInvoiceAndKOT(orderId) {
        if (isPrinting) {
            alertService.warning("A print job is already in progress.");
            return Promise.reject("Print job in progress");
        }

        isPrinting = true;
        alertService.info("Printing Invoice...");

        return new Promise((resolve, reject) => {
            let invoiceIframe = null;
            let kotIframe = null;
            let invoiceTimeout = null;
            let kotTimeout = null;

            const cleanup = () => {
                window.removeEventListener("message", handleMessage);
                if (invoiceIframe && invoiceIframe.parentNode) {
                    invoiceIframe.parentNode.removeChild(invoiceIframe);
                }
                if (kotIframe && kotIframe.parentNode) {
                    kotIframe.parentNode.removeChild(kotIframe);
                }
                if (invoiceTimeout) clearTimeout(invoiceTimeout);
                if (kotTimeout) clearTimeout(kotTimeout);
                isPrinting = false;
            };

            const startKotPrint = () => {
                if (invoiceTimeout) clearTimeout(invoiceTimeout);
                if (invoiceIframe && invoiceIframe.parentNode) {
                    invoiceIframe.parentNode.removeChild(invoiceIframe);
                }
                invoiceIframe = null;

                alertService.info("Printing KOT...");

                // Create KOT iframe
                kotIframe = document.createElement("iframe");
                kotIframe.style.position = "absolute";
                kotIframe.style.width = "1px";
                kotIframe.style.height = "1px";
                kotIframe.style.opacity = "0.01";
                kotIframe.style.left = "-9999px";
                kotIframe.style.top = "-9999px";
                kotIframe.style.border = "none";
                kotIframe.src = `/admin/print/kot/${orderId}`;

                kotTimeout = setTimeout(() => {
                    finishPrint();
                }, 2000);

                kotIframe.onerror = () => {
                    alertService.error("Printing Failed");
                    cleanup();
                    reject("KOT frame failed to load");
                };

                document.body.appendChild(kotIframe);
            };

            const finishPrint = () => {
                alertService.success("Printing Completed");
                cleanup();
                resolve();
            };

            const handleMessage = (event) => {
                if (event.data && event.data.type === "PRINT_COMPLETED" && String(event.data.orderId) === String(orderId)) {
                    if (event.data.target === "invoice") {
                        startKotPrint();
                    } else if (event.data.target === "kot") {
                        finishPrint();
                    }
                }
            };

            window.addEventListener("message", handleMessage);

            // Create Invoice iframe
            invoiceIframe = document.createElement("iframe");
            invoiceIframe.style.position = "absolute";
            invoiceIframe.style.width = "1px";
            invoiceIframe.style.height = "1px";
            invoiceIframe.style.opacity = "0.01";
            invoiceIframe.style.left = "-9999px";
            invoiceIframe.style.top = "-9999px";
            invoiceIframe.style.border = "none";
            invoiceIframe.src = `/admin/print/invoice/${orderId}`;

            invoiceTimeout = setTimeout(() => {
                startKotPrint();
            }, 2000);

            invoiceIframe.onerror = () => {
                alertService.error("Printing Failed");
                cleanup();
                reject("Invoice frame failed to load");
            };

            document.body.appendChild(invoiceIframe);
        });
    }
};
