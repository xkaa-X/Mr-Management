// Synthetic responses for frontend integration tests.
export function createFixtureTransport() {
    const categories=['needs','wants','savings','reserve'].map((kind,i)=>({id:i+1,kind,name:kind,is_preset:true}));
    const period={id:1,label:'Periode demo',start_date:'2026-12-01',end_date:'2026-12-31',status:'active'};
    const accounts=[{id:1,name:'Tunai',type:'cash',opening_balance:0,current_balance:1000000}];
    const transactions=[{id:1,description:'Gaji',type:'income',amount:1000000,transaction_at:'2026-12-01',status:'confirmed',financial_account_id:1,account:accounts[0]}];
    const allocations=[];
    const calls=[];
    const response=data=>({success:true,data});
    const request=async (method,path,{query={},body}={})=>{
        calls.push({method,path,query,body});
        if(path==='/api/user') return response({name:'Demo',email:'demo@example.com'});
        if(path==='/api/financial-profile') return response({payday_day:1,currency_code:'IDR'});
        if(path==='/api/financial-periods/active') return response(period);
        if(path==='/api/financial-periods') return response([period]);
        if(path==='/api/accounts') return response(accounts);
        if(path==='/api/budget-categories') return response(categories);
        if(path==='/api/wishlists') return response([]);
        if(path==='/api/scheduled-expenses') return response([]);
        if(path==='/api/calendar') return response({events:[]});
        if(path==='/api/dashboard') return response({summary:{monthly_income:1000000,total_expenses:0,allocated_budget:0,total_balance:1000000}});
        if(path==='/api/budget-allocations') return response({allocations});
        if(path==='/api/transactions' && method==='GET') return {...response(transactions),meta:{last_page:1}};
        if(path==='/api/transactions' && method==='POST') {
            const row={id:transactions.length+1,...body,status:'confirmed',account:accounts[0],category:categories.find(c=>c.id===body.budget_category_id),transaction_at:body.transaction_at};
            transactions.push(row); return response(row);
        }
        throw new Error('Unexpected fixture request: '+method+' '+path);
    };
    request.calls=calls;
    return request;
}
