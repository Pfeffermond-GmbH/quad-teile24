const ApiService = Shopware.Classes.ApiService;

class WeloOrderDocumentExporterApiService extends ApiService {

    constructor(httpClient, loginService, apiEndpoint = 'welo-order-document-export') {
        super(httpClient, loginService, apiEndpoint);
        this.basicConfig = {
            timeout: 30000
        };
    }

    exportOrders(params) {
        const headers = this.getBasicHeaders();
        return this.httpClient
            .post(`${this.getApiBasePath()}/export`, params, {
                ...{
                    responseType: "blob",
                    baseURL: Shopware.Context.api.apiPath,
                },
                headers
            })
            .then((response) => {
                if (typeof response.data === 'object' && response.headers && response.headers['content-disposition'] && response.headers['content-disposition'].split('filename=').length) {
                    response.data.filename = response.headers['content-disposition'].split('filename=')[1].split(';')[0];
                }
                return ApiService.handleResponse(response);
            });
    }
}

export default WeloOrderDocumentExporterApiService;
