export default {
    async print(elementId, type, branchId, fallbackFn) {
        if (fallbackFn) {
            fallbackFn();
        } else {
            window.print();
        }
        return false;
    }
};
