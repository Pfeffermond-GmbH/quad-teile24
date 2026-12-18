import WeloOrderDocumentExporterApiService from '../core/service/api/welo-order-document-exporter.api.service';

const {Application} = Shopware;

Application.addServiceProvider('WeloOrderDocumentExporterApiService', (container) => {
    const initContainer = Application.getContainer('init');
    return new WeloOrderDocumentExporterApiService(initContainer.httpClient, container.loginService);
});
