/**
 * First we will load all of this project's JavaScript dependencies which
 * includes Vue and other libraries. It is a great starting point when
 * building robust, powerful web applications with Vue and Laravel.
 */

require('./../../bootstrap');

import Vue from 'vue';

import DashboardPlugin from './../../plugins/dashboard-plugin';

import Global from './../../mixins/global';

import Form from './../../plugins/form';

// plugin setup
Vue.use(DashboardPlugin);

const app = new Vue({
    el: '#main-body',

    mixins: [
        Global
    ],

    data: function () {
        let form = new Form('tax-obligation');

        form.tax_type = form.tax_type || '';
        form.tax_type_custom = form.tax_type_custom || '';

        return {
            form: form,
            tax_type: form.tax_type,
        }
    },

    methods: {
        onTaxTypeChange(value) {
            this.tax_type = value;
            this.form.tax_type = value;

            if (value !== 'OTHER') {
                this.form.tax_type_custom = '';
            }
        },
    },
});
