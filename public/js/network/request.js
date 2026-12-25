export async function request(url, options) {
    try {
        const response = await fetch(url, options);

        // 4xx or 5xx errors
        if (!response.ok) {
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
