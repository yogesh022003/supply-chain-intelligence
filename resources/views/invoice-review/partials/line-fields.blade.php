<div class="line-fields {{ $invoiceLine ? 'invoice-fields' : '' }}" data-line>
    <label>Item code<input name="lines[{{ $i }}][code]" value="{{ $line['code'] ?? '' }}" maxlength="80" @required(!$invoiceLine)></label>
    <label>Description<input name="lines[{{ $i }}][description]" value="{{ $line['description'] ?? '' }}" maxlength="250" required></label>
    <label>{{ $invoiceLine ? 'Billed quantity' : 'Quantity' }}<input type="number" name="lines[{{ $i }}][quantity]" value="{{ $line['quantity'] ?? '' }}" min="{{ $invoiceLine ? 0 : 1 }}" max="1000000" step="1" @required(!$invoiceLine)></label>
    <label>{{ $invoiceLine ? 'Billed unit price (₹)' : 'Unit price (₹)' }}<input type="number" name="lines[{{ $i }}][price]" value="{{ $line['price'] ?? '' }}" min="0" max="100000000" step="0.01" @required(!$invoiceLine)></label>
    @if($invoiceLine)
    <label>Order line<select name="lines[{{ $i }}][match]">
        <option value="">Match by item code</option>
        <option value="-1" @selected(($line['match'] ?? null) !== null && (int)$line['match'] === -1)>Unmatched</option>
        @foreach($invoice->purchaseOrder->lines as $index => $orderLine)
        <option value="{{ $index }}" @selected(($line['match'] ?? null) !== null && (int)$line['match'] === $index)>{{ $orderLine['code'] }} · {{ $orderLine['description'] }}</option>
        @endforeach
    </select></label>
    <label>PDF page<input type="number" name="lines[{{ $i }}][page]" value="{{ $line['page'] ?? '' }}" min="1" max="10000" step="1"></label>
    @endif
    <button class="button secondary remove-line" type="button" data-remove-line aria-label="Remove line">×</button>
</div>
