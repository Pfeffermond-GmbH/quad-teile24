module.exports = () => {
    const analyticsGatewayBaseURL = process.env.ANALYTICS_GATEWAY_BASE_URL || 'https://analytics.shopware.io/v1';

    return {
        plugins: [
            (compiler) => new compiler.webpack.DefinePlugin({
                AnalyticsGatewayBaseURL: JSON.stringify(analyticsGatewayBaseURL),
            }).apply(compiler),
        ],
    };
};
