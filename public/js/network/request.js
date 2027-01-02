export async function request(url, options, onHttpErrorCallback) {
    try {
        const response = await fetch(url, options);

        // 4xx or 5xx errors
        if (!response.ok) {
            await onHttpErrorCallback?.(response);
            return null;
        }

        return response;
    }

    // No response
    catch (error) {
        console.error(error);
        return null;
    }
}
