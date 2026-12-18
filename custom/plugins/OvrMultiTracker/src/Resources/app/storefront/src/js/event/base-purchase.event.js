import SummaryHelper from "../helper/summary.helper";
import BaseEvent from "./base.event";
import DomAccessHelper from 'src/helper/dom-access.helper';

export default class BasePurchaseEvent extends BaseEvent {
    supports(controllerName, actionName) {
        let isFinishPage = (controllerName === 'checkout' && actionName === 'finishpage');
        if (!isFinishPage) {
            return false;
        }
        return !this.isAlreadyTracked();
    }

    execute() {
        let dataContainer = DomAccessHelper.querySelector(document, '.extended-analytics-finish', false);
        let summary = SummaryHelper.getSummary(dataContainer);
        let transactionId = summary.transactionId;
        this.addTransactionIdToLocalStorage(transactionId);

        if(window.ovrMultiTrackerDebugMode){
            console.group(this.tracker + ": Purchase triggered");
            console.log(summary);
            console.groupEnd();
        }

        this.track(summary);
    }

    addTransactionIdToLocalStorage(transactionId) {
        let localStorageValue = window.localStorage.getItem('ovrMultiTrackerTransactionIds');
        let trackedTransactionIds = [];
        if (localStorageValue !== null) {
            try {
                trackedTransactionIds = JSON.parse(localStorageValue);
            } catch (e) {
            }
        }
        if (!trackedTransactionIds.includes(transactionId)) {
            trackedTransactionIds.push(transactionId);
        }
        setTimeout(() => {
            window.localStorage.setItem('ovrMultiTrackerTransactionIds', JSON.stringify(trackedTransactionIds));
        }, 1000);
    }

    isAlreadyTracked() {
        let summary = SummaryHelper.getSummary();
        let transactionId = summary.transactionId;
        let localStorageValue = window.localStorage.getItem('ovrMultiTrackerTransactionIds');
        let trackedTransactionIds = [];
        if (localStorageValue !== null) {
            try {
                trackedTransactionIds = JSON.parse(localStorageValue);
            } catch (e) {
            }
        }
        return trackedTransactionIds.includes(transactionId);
    }
}