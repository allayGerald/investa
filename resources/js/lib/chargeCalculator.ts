/**
 * DSE Stock Transaction Charge Calculator
 * Based on the DSE contract note structure
 */

export interface BrokerageBreakdown {
    firstTier: {
        amount: number;
        rate: number;
        commission: number;
    };
    secondTier: {
        amount: number;
        rate: number;
        commission: number;
    };
    thirdTier: {
        amount: number;
        rate: number;
        commission: number;
    };
    total: number;
}

export interface ChargeBreakdown {
    grossAmount: number;
    brokerageBreakdown: BrokerageBreakdown;
    brokerage: number;
    vat: number;
    dseLevy: number;
    csdrLevy: number;
    fidelityLevy: number;
    cmsaLevy: number;
    total: number;
}

/**
 * Calculate detailed tiered brokerage commission breakdown
 * - First TZS 10,000,000: 1.70%
 * - Next TZS 40,000,000: 1.50%
 * - Over TZS 50,000,000: 0.80%
 */
function calculateBrokerageBreakdown(grossAmount: number): BrokerageBreakdown {
    let remaining = grossAmount;
    
    // First tier: 0 - 10,000,000 at 1.70%
    const firstTierAmount = Math.min(remaining, 10000000);
    const firstTierCommission = firstTierAmount * 0.017;
    remaining -= firstTierAmount;
    
    // Second tier: 10,000,001 - 50,000,000 at 1.50%
    const secondTierAmount = remaining > 0 ? Math.min(remaining, 40000000) : 0;
    const secondTierCommission = secondTierAmount * 0.015;
    remaining -= secondTierAmount;
    
    // Third tier: Over 50,000,000 at 0.80%
    const thirdTierAmount = remaining > 0 ? remaining : 0;
    const thirdTierCommission = thirdTierAmount * 0.008;
    
    const total = firstTierCommission + secondTierCommission + thirdTierCommission;
    
    return {
        firstTier: {
            amount: Math.round(firstTierAmount * 100) / 100,
            rate: 1.70,
            commission: Math.round(firstTierCommission * 100) / 100,
        },
        secondTier: {
            amount: Math.round(secondTierAmount * 100) / 100,
            rate: 1.50,
            commission: Math.round(secondTierCommission * 100) / 100,
        },
        thirdTier: {
            amount: Math.round(thirdTierAmount * 100) / 100,
            rate: 0.80,
            commission: Math.round(thirdTierCommission * 100) / 100,
        },
        total: Math.round(total * 100) / 100,
    };
}

/**
 * Calculate all DSE charges for a transaction with detailed breakdown
 */
export function calculateDSECharges(grossAmount: number): ChargeBreakdown {
    if (grossAmount <= 0) {
        return {
            grossAmount: 0,
            brokerageBreakdown: {
                firstTier: { amount: 0, rate: 1.70, commission: 0 },
                secondTier: { amount: 0, rate: 1.50, commission: 0 },
                thirdTier: { amount: 0, rate: 0.80, commission: 0 },
                total: 0,
            },
            brokerage: 0,
            vat: 0,
            dseLevy: 0,
            csdrLevy: 0,
            fidelityLevy: 0,
            cmsaLevy: 0,
            total: 0,
        };
    }

    // Calculate detailed brokerage commission breakdown
    const brokerageBreakdown = calculateBrokerageBreakdown(grossAmount);
    const brokerage = brokerageBreakdown.total;

    // Calculate VAT on brokerage (16%)
    const vat = brokerage * 0.16;

    // Calculate fixed percentage levies
    const dseLevy = grossAmount * 0.0017; // 0.17%
    const csdrLevy = grossAmount * 0.0007; // 0.07%
    const fidelityLevy = grossAmount * 0.0002; // 0.02%
    const cmsaLevy = grossAmount * 0.0014; // 0.14%

    const total = brokerage + vat + dseLevy + csdrLevy + fidelityLevy + cmsaLevy;

    return {
        grossAmount: Math.round(grossAmount * 100) / 100,
        brokerageBreakdown,
        brokerage: Math.round(brokerage * 100) / 100,
        vat: Math.round(vat * 100) / 100,
        dseLevy: Math.round(dseLevy * 100) / 100,
        csdrLevy: Math.round(csdrLevy * 100) / 100,
        fidelityLevy: Math.round(fidelityLevy * 100) / 100,
        cmsaLevy: Math.round(cmsaLevy * 100) / 100,
        total: Math.round(total * 100) / 100,
    };
}

/**
 * Format currency for display (TZS)
 */
export function formatCurrency(amount: number): string {
    return new Intl.NumberFormat('en-TZ', {
        style: 'currency',
        currency: 'TZS',
        minimumFractionDigits: 2,
    }).format(amount);
}

/**
 * Format percentage for display
 */
export function formatPercentage(percentage: number | undefined): string {
    if (percentage === undefined || percentage === null) {
        return '0.00%';
    }
    return `${percentage.toFixed(2)}%`;
}

/**
 * Calculate total amount based on transaction type
 * For buy: total = gross + charges (user pays more)
 * For sell: total = gross - charges (user receives less)
 */
export function calculateTotalAmount(grossAmount: number, totalCharges: number, transactionType: 'buy' | 'sell'): number {
    if (transactionType === 'buy') {
        return grossAmount + totalCharges;
    } else {
        return grossAmount - totalCharges;
    }
}
