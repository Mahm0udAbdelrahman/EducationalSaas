<x-portal-layout :tenant="$tenant" :title="__('Wallet')">
    <h1>{{ $student->name }}</h1>
    @include('portal.partials.student-nav', ['student' => $student, 'active' => 'wallet'])

    <section class="card">
        <h2>{{ __('Wallet balance') }}</h2>
        <p style="font-size: 2rem; font-weight: 700; margin: 0;">{{ $balance }} {{ __('EGP') }}</p>
        <p class="muted">{{ __('Top up with a recharge card from the center, or pay at the center.') }}</p>

        <form method="POST" action="{{ route('tenant.portal.wallet.redeem', $student) }}" style="display: flex; gap: .5rem; max-width: 28rem;">
            @csrf
            <input name="code" placeholder="XXXX-XXXX-XXXX" autocomplete="off" required style="text-transform: uppercase;">
            <button type="submit">{{ __('Recharge') }}</button>
        </form>
    </section>

    <section class="card">
        <h2>{{ __('History') }}</h2>
        @if ($transactions->isEmpty())
            <p class="empty">{{ __('No transactions yet.') }}</p>
        @else
            <div class="table-wrap">
                <table>
                    <tbody>
                        @foreach ($transactions as $transaction)
                            <tr>
                                <td>{{ $transaction->created_at->translatedFormat('j M Y') }}</td>
                                <td>{{ $transaction->description }}</td>
                                <td style="direction: ltr; text-align: end; color: {{ (float) $transaction->amount < 0 ? '#b91c1c' : '#047857' }};">{{ $transaction->amount }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-portal-layout>
