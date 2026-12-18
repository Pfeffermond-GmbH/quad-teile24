import template from './sw-cms-el-config-period-request-form.html.twig';
import './sw-cms-el-config-period-request-form.scss';

const { Mixin } = Shopware;

export default {
    template,

    emits: ['element-update'],

    inject: ['repositoryFactory'],

    mixins: [
        Mixin.getByName('cms-element'),
    ],

    computed: {
        freeInputsSideBySideOptions() {
            return [
                {
                    id: 1,
                    value: '1',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInputsSideBySide.value1Label'),
                },
                {
                    id: 2,
                    value: '2',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInputsSideBySide.value2Label'),
                },
                {
                    id: 3,
                    value: '3',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInputsSideBySide.value3Label'),
                },
            ];
        },

        freeInputTypeOptions() {
            return [
                {
                    id: 1,
                    value: 'select',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInputType.selectLabel'),
                },
                {
                    id: 2,
                    value: 'input',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInputType.inputLabel'),
                },
                {
                    id: 3,
                    value: 'textarea',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInputType.textareaLabel'),
                },
            ];
        },

        freeInputType2Options() {
            return [
                {
                    id: 1,
                    value: 'select',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput2Type.selectLabel'),
                },
                {
                    id: 2,
                    value: 'input',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput2Type.inputLabel'),
                },
                {
                    id: 3,
                    value: 'textarea',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput2Type.textareaLabel'),
                },
            ];
        },

        freeInputType3Options() {
            return [
                {
                    id: 1,
                    value: 'select',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput3Type.selectLabel'),
                },
                {
                    id: 2,
                    value: 'input',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput3Type.inputLabel'),
                },
                {
                    id: 3,
                    value: 'textarea',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput3Type.textareaLabel'),
                },
            ];
        },

        freeInputType4Options() {
            return [
                {
                    id: 1,
                    value: 'select',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput4Type.selectLabel'),
                },
                {
                    id: 2,
                    value: 'input',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput4Type.inputLabel'),
                },
                {
                    id: 3,
                    value: 'textarea',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput4Type.textareaLabel'),
                },
            ];
        },

        freeInputType5Options() {
            return [
                {
                    id: 1,
                    value: 'select',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput5Type.selectLabel'),
                },
                {
                    id: 2,
                    value: 'input',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput5Type.inputLabel'),
                },
                {
                    id: 3,
                    value: 'textarea',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput5Type.textareaLabel'),
                },
            ];
        },

        freeInputType6Options() {
            return [
                {
                    id: 1,
                    value: 'select',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput6Type.selectLabel'),
                },
                {
                    id: 2,
                    value: 'input',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput6Type.inputLabel'),
                },
                {
                    id: 3,
                    value: 'textarea',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput6Type.textareaLabel'),
                },
            ];
        },

        freeInputType7Options() {
            return [
                {
                    id: 1,
                    value: 'select',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput7Type.selectLabel'),
                },
                {
                    id: 2,
                    value: 'input',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput7Type.inputLabel'),
                },
                {
                    id: 3,
                    value: 'textarea',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput7Type.textareaLabel'),
                },
            ];
        },

        freeInputType8Options() {
            return [
                {
                    id: 1,
                    value: 'select',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput8Type.selectLabel'),
                },
                {
                    id: 2,
                    value: 'input',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput8Type.inputLabel'),
                },
                {
                    id: 3,
                    value: 'textarea',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput8Type.textareaLabel'),
                },
            ];
        },

        freeInputType9Options() {
            return [
                {
                    id: 1,
                    value: 'select',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput9Type.selectLabel'),
                },
                {
                    id: 2,
                    value: 'input',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput9Type.inputLabel'),
                },
                {
                    id: 3,
                    value: 'textarea',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput9Type.textareaLabel'),
                },
            ];
        },

        freeInputType10Options() {
            return [
                {
                    id: 1,
                    value: 'select',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput10Type.selectLabel'),
                },
                {
                    id: 2,
                    value: 'input',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput10Type.inputLabel'),
                },
                {
                    id: 3,
                    value: 'textarea',
                    label: this.$tc('sw-cms.elements.configPeriodRequestForm.tab.freeinputstab.freeInput10Type.textareaLabel'),
                },
            ];
        },
    },

    created() {
        this.createdComponent();
    },

    methods: {
        createdComponent() {
            this.initElementConfig('period-request-form');
        },

        onBlur(content) {
            this.emitChanges(content);
        },

        onInput(content) {
            this.emitChanges(content);
        },

        emitChanges(content) {
            if (content !== this.element.config.periodRequestFormText.value) {
                this.element.config.periodRequestFormText.value = content;
                this.$emit('element-update', this.element);
            }
        },
    },
};
