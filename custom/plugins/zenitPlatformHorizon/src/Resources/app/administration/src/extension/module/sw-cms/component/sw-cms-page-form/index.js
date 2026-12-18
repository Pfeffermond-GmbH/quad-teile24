Shopware.Component.override('sw-cms-page-form',  {
    computed: {
        slotPositions() {
            const zenSlotPositions = {
                'left-bottom-left': 350,
                'left-bottom-right': 450,
                'right-top-left': 2150,
                'right-top-right': 2250,
                'col1': 5010,
                'col2': 5020,
                'col3': 5030,
                'col4': 5040,
                'col5': 5050,
                'col6': 5060,
                'col7': 5070,
                'col8': 5080,
                'col9': 5090,
                'col10': 5100,
                'col11': 5110,
                'col12': 5120,
                'col1row1': 6100,
                'col1row2': 6150,
                'col2row1': 6200,
                'col2row2': 6250,
                'col3row1': 6300,
                'col3row2': 6350,
                'col4row1': 6400,
                'col4row2': 6450,
                'col5row1': 6500,
                'col5row2': 6550,
                'col6row1': 6600,
                'col6row2': 6650,
            };
            return {
                ...zenSlotPositions,
                ...this.$super('slotPositions'),
            };
        },
    },
});