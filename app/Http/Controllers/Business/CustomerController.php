<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::withCount('submissions');
        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%");
            });
        }
        $customers = $query->latest()->paginate(15)->withQueryString();

        return view('business.customers.index', compact('customers'));
    }

    public function show(Customer $customer)
    {
        abort_unless((int) $customer->business_id === (int) auth()->user()->business_id, 404);
        $customer->load(['submissions' => fn ($q) => $q->with('job')->latest()]);

        return view('business.customers.show', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        abort_unless((int) $customer->business_id === (int) $request->user()->business_id, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $customer->update($data);
        ActivityLogger::log('customer.updated', 'Customer "' . $customer->name . '" updated', $customer);

        return back()->with('success', 'Customer updated.');
    }

    public function destroy(Customer $customer)
    {
        abort_unless((int) $customer->business_id === (int) auth()->user()->business_id, 404);
        $customer->delete();
        ActivityLogger::log('customer.deleted', 'Customer "' . $customer->name . '" deleted (soft delete)', $customer);

        return redirect()->route('admin.customers.index')->with('success', 'Customer removed. Requests remain preserved.');
    }
}
