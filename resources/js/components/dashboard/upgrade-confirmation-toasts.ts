import type { NetworkTerms } from '@/types';

type UpgradeToast = {
    title: string;
    message: string;
};

export const SAVE_FAILED_TOAST = {
    title: "Couldn't save changes",
    message: "Your update status wasn't saved. Please try again.",
    variant: 'error',
} as const;

export function confirmedToast(
    terms: NetworkTerms,
    usernames: string[],
    isEveryDelegateUpdated: boolean,
    delegateCount: number,
): UpgradeToast {
    if (isEveryDelegateUpdated) {
        return {
            title: `All ${terms.plural} updated`,
            message:
                delegateCount === 1
                    ? `${usernames[0]} has been marked as updated.`
                    : `All ${delegateCount} ${terms.plural} have been marked as updated.`,
        };
    }

    return {
        title: 'Update confirmed',
        message:
            usernames.length === 1
                ? `${usernames[0]} was marked as updated.`
                : `${usernames.length} ${terms.plural} were marked as updated.`,
    };
}

export function removedToast(
    terms: NetworkTerms,
    usernames: string[],
): UpgradeToast {
    return usernames.length === 1
        ? {
              title: 'Confirmation removed',
              message: `${usernames[0]} is no longer marked as updated.`,
          }
        : {
              title: 'Confirmations removed',
              message: `${usernames.length} ${terms.plural} are no longer marked as updated.`,
          };
}
