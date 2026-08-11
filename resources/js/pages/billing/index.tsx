import { Head, router, useForm } from '@inertiajs/react';
import { AlertTriangle } from 'lucide-react';

import { BillingStatusBadge } from '@/components/billing/status-badge';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { formatCentsAsCurrency } from '@/lib/formatters';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { BillingPageProps, PlanOption } from '@/types/billing';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Plano e cobrança', href: '/cobranca' }];

function priceFor(plan: PlanOption, prices: BillingPageProps['prices'], seatsUsed: number): string {
    if (plan.value === 'individual') {
        return `${formatCentsAsCurrency(prices.individual_cents)}/mês`;
    }

    const seats = Math.max(seatsUsed, 1);

    return `${formatCentsAsCurrency(prices.office_seat_cents)}/assento — ${formatCentsAsCurrency(prices.office_seat_cents * seats)}/mês com ${seats} assento(s)`;
}

export default function BillingIndex({
    plan,
    plan_label,
    plans,
    seats_used,
    status,
    status_label,
    locks_write,
    is_founding_partner,
    trial_ends_at,
    subscription,
    payments,
    can_manage,
    prices,
}: BillingPageProps) {
    const subscribeForm = useForm({ plan: 'office' as PlanOption['value'] });

    function subscribe(target: PlanOption) {
        subscribeForm.setData('plan', target.value);
        subscribeForm.post(route('billing.subscribe'));
    }

    function changePlan(target: PlanOption) {
        router.put(route('billing.change-plan'), { plan: target.value }, { preserveScroll: true });
    }

    function cancel() {
        if (confirm('Cancelar a assinatura? O escritório perde acesso de escrita quando o período pago atual terminar.')) {
            router.post(route('billing.cancel'), {}, { preserveScroll: true });
        }
    }

    const hasSubscription = subscription !== null && subscription.canceled_at === null;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Plano e cobrança" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <header>
                    <h1 className="font-serif text-3xl font-semibold">Plano e cobrança</h1>
                    <p className="text-muted-foreground mt-1 text-sm">Assentos, forma de pagamento e histórico da assinatura do escritório.</p>
                </header>

                {locks_write && (
                    <Alert variant="destructive">
                        <AlertTriangle className="size-4" />
                        <AlertTitle>Escrita travada</AlertTitle>
                        <AlertDescription>
                            A assinatura está pendente. Assine ou regularize o pagamento abaixo para voltar a criar e editar dados.
                        </AlertDescription>
                    </Alert>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-3 text-xl">
                            {plan_label}
                            <BillingStatusBadge status={status} label={status_label} />
                        </CardTitle>
                        <CardDescription>
                            {seats_used} assento(s) em uso
                            {is_founding_partner && ' — piloto gratuito, nunca cobrado'}
                            {!is_founding_partner && trial_ends_at && status === 'trialing' && (
                                <> — trial até {new Date(trial_ends_at).toLocaleDateString('pt-BR')}</>
                            )}
                        </CardDescription>
                    </CardHeader>

                    {can_manage && hasSubscription && !is_founding_partner && (
                        <CardFooter>
                            <Button variant="ghost" className="text-destructive hover:text-destructive" onClick={cancel}>
                                Cancelar assinatura
                            </Button>
                        </CardFooter>
                    )}
                </Card>

                {can_manage && !is_founding_partner && (
                    <div className="grid gap-4 sm:grid-cols-2">
                        {plans.map((option) => {
                            const isCurrent = option.value === plan && hasSubscription;
                            const exceedsSeats = option.max_seats !== null && seats_used > option.max_seats;

                            return (
                                <Card key={option.value}>
                                    <CardHeader>
                                        <CardTitle className="text-lg">{option.label}</CardTitle>
                                        <CardDescription>{priceFor(option, prices, seats_used)}</CardDescription>
                                        {option.max_seats !== null && (
                                            <CardDescription>Até {option.max_seats} assento(s)</CardDescription>
                                        )}
                                    </CardHeader>
                                    <CardFooter>
                                        <Button
                                            className="w-full"
                                            disabled={isCurrent || exceedsSeats}
                                            onClick={() => (hasSubscription ? changePlan(option) : subscribe(option))}
                                        >
                                            {isCurrent ? 'Plano atual' : hasSubscription ? 'Mudar para este plano' : 'Assinar'}
                                        </Button>
                                    </CardFooter>
                                </Card>
                            );
                        })}
                    </div>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle className="text-lg">Histórico de pagamentos</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {payments.length === 0 ? (
                            <p className="text-muted-foreground text-sm">Nenhum pagamento registrado ainda.</p>
                        ) : (
                            <ul className="divide-border divide-y">
                                {payments.map((payment) => (
                                    <li key={payment.uuid} className="flex items-center justify-between py-3 text-sm">
                                        <span>Vencimento {new Date(payment.due_date).toLocaleDateString('pt-BR')}</span>
                                        <span className="font-mono">{payment.amount_formatted}</span>
                                        <span>{payment.status_label}</span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
